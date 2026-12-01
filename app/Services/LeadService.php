<?php

namespace App\Services;

use App\Dto\Lead\CreateLeadDto;
use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Events\OrderCreated;
use App\Models\Lead;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Site;
use App\Services\Orders\OrderCreator;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LeadService
{
    public function __construct(
        protected OrderCreator $orderCreator
    ) {}

    public function convertToOrder(Lead $lead, ?int $actorId = null): array
    {
        $createdOrder = null;

        $result = DB::transaction(function () use ($lead, $actorId, &$createdOrder) {
            $lockedLead = Lead::where('id', $lead->id)->lockForUpdate()->firstOrFail();

            if ($lockedLead->converted_order_id) {
                return [
                    'success' => true,
                    'order_id' => $lockedLead->converted_order_id,
                    'message' => 'Заказ уже был создан ранее',
                ];
            }

            $commentParts = [];
            $commentParts[] = "Заявка #{$lockedLead->id} ({$lockedLead->type_label})";
            if ($lockedLead->page_url) {
                $commentParts[] = "Страница: {$lockedLead->page_url}";
            }
            if ($lockedLead->message) {
                $commentParts[] = "Сообщение: {$lockedLead->message}";
            }
            $comment = implode("\n", $commentParts);

            $productName = $lockedLead->product_name ?: ($lockedLead->type_label ?: 'Заявка с сайта');

            $order = $this->orderCreator->create(
                siteId: $lockedLead->site_id,
                data: [
                    'customer_id' => $lockedLead->customer_id,
                    'client_name' => $lockedLead->name,
                    'client_phone' => $lockedLead->phone,
                    'client_email' => $lockedLead->email,
                    'client_comment' => $comment,
                    'order_items' => [
                        [
                            'product_id' => $lockedLead->product_id,
                            'product_variant_id' => $lockedLead->product_variant_id,
                            'name' => $productName,
                            'variant_title' => $lockedLead->variant_title,
                            'sku' => $lockedLead->product_sku,
                            'qty' => max((int) ($lockedLead->quantity ?? 1), 1),
                            'price' => ($lockedLead->product_id || $lockedLead->product_variant_id) ? null : 0,
                        ],
                    ],
                    'extra_data' => array_merge($lockedLead->extra_data ?? [], [
                        'from_lead_id' => $lockedLead->id,
                        'lead_type' => $lockedLead->type?->value ?? (string) $lockedLead->type,
                    ]),
                ],
                actorId: $actorId
            );

            $lockedLead->update([
                'status' => LeadStatus::CONVERTED,
                'converted_order_id' => $order->id,
                'manager_id' => $lockedLead->manager_id ?: $actorId,
            ]);

            $createdOrder = $order;

            return [
                'success' => true,
                'order_id' => $order->id,
                'lead' => $lockedLead->fresh(),
            ];
        });

        if ($createdOrder) {
            event(new OrderCreated($createdOrder));
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>|CreateLeadDto  $data
     */
    public function isDuplicateAndAcquireLock(Site $site, array|CreateLeadDto $data): bool
    {
        if ($data instanceof CreateLeadDto) {
            $data = $data->toArray();
        }

        $phone = $data['client_phone'] ?? null;
        $normalizedPhone = $phone ? PhoneNumber::normalize($phone) : null;
        $email = isset($data['client_email']) ? trim(mb_strtolower($data['client_email'])) : null;
        $externalId = $data['external_id'] ?? null;
        $type = $data['type'] ?? 'callback';

        if ($externalId) {
            $duplicate = Lead::where('site_id', $site->id)
                ->where('external_id', (string) $externalId)
                ->exists();

            if (! $duplicate) {
                $extPendingKey = "incoming_lead_ext:{$site->id}:{$externalId}";
                $acquired = Cache::add($extPendingKey, true, now()->addSeconds(60));
                if (! $acquired) {
                    $duplicate = true;
                }
            }

            if ($duplicate) {
                Log::channel('webhooks')->info('Incoming lead deduplicated by external_id', [
                    'site_id' => $site->id,
                    'external_id' => $externalId,
                ]);

                return true;
            }
        }

        $contactIdentifier = $normalizedPhone ? "phone:{$normalizedPhone}" : ($email ? "email:{$email}" : null);

        if ($contactIdentifier) {
            $leadType = LeadType::tryFrom((string) $type);
            $resolvedProduct = [];
            $productKeySuffix = '';

            if ($leadType?->isProductRelated()) {
                $resolvedProduct = $this->resolveProductAndVariant($site->id, $data);
                $productKeySuffix = $this->buildProductDeduplicationSuffix($resolvedProduct, $data);
            }

            $pendingKey = "incoming_lead_pending:{$site->id}:{$contactIdentifier}:{$type}{$productKeySuffix}";
            $query = Lead::where('site_id', $site->id)
                ->where('type', $type)
                ->where('status', LeadStatus::NEW->value);

            if ($normalizedPhone) {
                $query->where('phone', $normalizedPhone);
            } else {
                $query->whereRaw('LOWER(email) = ?', [$email]);
            }

            if ($leadType?->isProductRelated()) {
                $this->applyProductDuplicateFilter($query, $resolvedProduct, $data);
            }

            $duplicate = $query->exists();

            if (! $duplicate) {
                $acquired = Cache::add($pendingKey, true, now()->addSeconds(30));
                if (! $acquired) {
                    $duplicate = true;
                }
            }

            if ($duplicate) {
                Log::channel('webhooks')->info('Incoming lead deduplicated by contact and type', [
                    'site_id' => $site->id,
                    'contact' => $contactIdentifier,
                    'type' => $type,
                ]);

                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{product_id: int|null, product_variant_id: int|null, product_name: string|null, product_sku: string|null, variant_title: string|null}
     */
    public function resolveProductAndVariant(int $siteId, array $data): array
    {
        $productId = ! empty($data['product_id']) ? (int) $data['product_id'] : null;
        $variantId = ! empty($data['product_variant_id']) ? (int) $data['product_variant_id'] : null;
        $sku = ! empty($data['product_sku']) ? trim((string) $data['product_sku']) : null;
        $productName = ! empty($data['product_name']) ? trim((string) $data['product_name']) : null;
        $variantTitle = ! empty($data['variant_title']) ? trim((string) $data['variant_title']) : null;

        $resolvedVariant = null;
        $resolvedProduct = null;

        if ($variantId) {
            $resolvedVariant = ProductVariant::with('product')->find($variantId);
            if ($resolvedVariant?->product && (int) $resolvedVariant->product->site_id !== $siteId) {
                $resolvedVariant = null;
                $variantId = null;
            }
        } elseif (! empty($data['external_variant_id'])) {
            $extVarId = (string) $data['external_variant_id'];
            $resolvedVariant = ProductVariant::where('external_id', $extVarId)
                ->whereHas('product', fn ($q) => $q->where('site_id', $siteId))
                ->with('product')
                ->first();
        } elseif ($sku) {
            $resolvedVariant = ProductVariant::where('sku', $sku)
                ->whereHas('product', fn ($q) => $q->where('site_id', $siteId))
                ->with('product')
                ->first();
        }

        if ($resolvedVariant) {
            $variantId = $resolvedVariant->id;
            $productId = $resolvedVariant->product_id;
            $variantTitle = $variantTitle ?: $resolvedVariant->title;
            $sku = $sku ?: $resolvedVariant->sku;
            $productName = $productName ?: $resolvedVariant->product?->name;
        } else {
            if ($productId) {
                $resolvedProduct = Product::where('site_id', $siteId)->find($productId);
                if (! $resolvedProduct) {
                    $productId = null;
                }
            } elseif (! empty($data['external_product_id'])) {
                $extProdId = (string) $data['external_product_id'];
                $resolvedProduct = Product::where('site_id', $siteId)
                    ->where('external_id', $extProdId)
                    ->first();
            } elseif ($sku) {
                $resolvedProduct = Product::where('site_id', $siteId)
                    ->where('sku', $sku)
                    ->first();
            }

            if ($resolvedProduct) {
                $productId = $resolvedProduct->id;
                $sku = $sku ?: $resolvedProduct->sku;
                $productName = $productName ?: $resolvedProduct->name;
            }
        }

        return [
            'product_id' => $productId,
            'product_variant_id' => $variantId,
            'product_name' => $productName,
            'product_sku' => $sku,
            'variant_title' => $variantTitle,
        ];
    }

    /**
     * @param  Builder<Lead>  $query
     * @param  array{product_id: int|null, product_variant_id: int|null, product_name: string|null, product_sku: string|null, variant_title: string|null}  $resolvedProduct
     * @param  array<string, mixed>  $data
     */
    public function applyProductDuplicateFilter($query, array $resolvedProduct, array $data): void
    {
        if (! empty($resolvedProduct['product_variant_id'])) {
            $query->where('product_variant_id', $resolvedProduct['product_variant_id']);

            return;
        }

        if (! empty($resolvedProduct['product_id'])) {
            $query->where('product_id', $resolvedProduct['product_id']);
            if (! empty($resolvedProduct['variant_title'])) {
                $query->where('variant_title', $resolvedProduct['variant_title']);
            } else {
                $query->whereNull('product_variant_id');
            }

            return;
        }

        if (! empty($resolvedProduct['product_sku'])) {
            $query->where('product_sku', $resolvedProduct['product_sku']);

            return;
        }

        if (! empty($resolvedProduct['product_name'])) {
            $query->where('product_name', $resolvedProduct['product_name']);
        }
    }

    /**
     * @param  array{product_id: int|null, product_variant_id: int|null, product_name: string|null, product_sku: string|null, variant_title: string|null}  $resolvedProduct
     * @param  array<string, mixed>  $data
     */
    protected function buildProductDeduplicationSuffix(array $resolvedProduct, array $data): string
    {
        if (! empty($resolvedProduct['product_variant_id'])) {
            return ':v:'.$resolvedProduct['product_variant_id'];
        }
        if (! empty($data['external_variant_id'])) {
            return ':ev:'.(string) $data['external_variant_id'];
        }
        if (! empty($resolvedProduct['product_id'])) {
            $suffix = ':p:'.$resolvedProduct['product_id'];
            if (! empty($resolvedProduct['variant_title'])) {
                $suffix .= ':vt:'.md5($resolvedProduct['variant_title']);
            }

            return $suffix;
        }
        if (! empty($data['external_product_id'])) {
            return ':ep:'.(string) $data['external_product_id'];
        }
        if (! empty($resolvedProduct['product_sku'])) {
            return ':sku:'.$resolvedProduct['product_sku'];
        }
        if (! empty($resolvedProduct['product_name'])) {
            return ':name:'.md5($resolvedProduct['product_name']);
        }

        return '';
    }
}
