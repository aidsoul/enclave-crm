<?php

namespace App\Services\Orders;

use App\Models\Customer;
use App\Support\PhoneNumber;
use Illuminate\Database\QueryException;

class CustomerResolver
{
    public function resolve(int $siteId, array $data): ?Customer
    {
        if (! empty($data['customer_id'])) {
            $customer = Customer::where('id', $data['customer_id'])
                ->where('site_id', $siteId)
                ->first();

            if ($customer) {
                return $customer;
            }
        }

        $name = $data['client_name'] ?? ($data['client_data']['name'] ?? null);
        $phone = $data['client_phone'] ?? ($data['client_data']['phone'] ?? null);
        $email = $data['client_email'] ?? ($data['client_data']['email'] ?? null);
        $address = $data['client_address'] ?? ($data['client_data']['address'] ?? null);
        $externalId = $data['external_customer_id'] ?? ($data['client_external_id'] ?? ($data['client_data']['external_id'] ?? null));

        $name = isset($name) ? trim((string) $name) : null;
        $name = $name !== '' ? $name : null;

        $phone = isset($phone) ? trim((string) $phone) : null;
        $phone = $phone !== '' ? $phone : null;

        $email = isset($email) ? trim(mb_strtolower((string) $email)) : null;
        $email = $email !== '' ? $email : null;

        $address = isset($address) ? trim((string) $address) : null;
        $address = $address !== '' ? $address : null;

        $externalId = isset($externalId) ? trim((string) $externalId) : null;
        $externalId = $externalId !== '' ? $externalId : null;

        if (! $name && ! $phone && ! $email && ! $externalId) {
            return null;
        }

        $normalizedPhone = $this->normalizePhone($phone);
        $customer = null;

        if ($externalId) {
            $customer = Customer::where('site_id', $siteId)
                ->where('external_id', $externalId)
                ->lockForUpdate()
                ->first();
        }

        if (! $customer && ($normalizedPhone || $phone)) {
            $customer = Customer::where('site_id', $siteId)
                ->where(function ($query) use ($normalizedPhone, $phone) {
                    if ($normalizedPhone) {
                        $query->where('phone', $normalizedPhone)
                            ->orWhere('phone', '+'.$normalizedPhone);
                    }
                    if ($phone && $phone !== $normalizedPhone && $phone !== ('+'.$normalizedPhone)) {
                        $query->orWhere('phone', $phone);
                    }
                })
                ->lockForUpdate()
                ->first();
        }

        if (! $customer && $email) {
            $customer = Customer::where('site_id', $siteId)
                ->whereRaw('LOWER(email) = ?', [$email])
                ->lockForUpdate()
                ->first();
        }

        if ($customer) {
            $this->updateMissingOrImprovedFields($customer, $externalId, $normalizedPhone, $phone, $name, $email, $address);

            return $customer;
        }

        $phoneToSave = $normalizedPhone ?: $phone;
        $finalName = $name ?: ($phoneToSave ? "Клиент {$phoneToSave}" : ($email ?: 'Клиент'));

        try {
            return Customer::create([
                'site_id' => $siteId,
                'external_id' => $externalId,
                'name' => $finalName,
                'phone' => $phoneToSave,
                'email' => $email,
                'address' => $address,
            ]);
        } catch (QueryException $e) {
            if ($externalId) {
                $existing = Customer::where('site_id', $siteId)
                    ->where('external_id', $externalId)
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            if ($phoneToSave) {
                $existing = Customer::where('site_id', $siteId)
                    ->where('phone', $phoneToSave)
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            if ($email) {
                $existing = Customer::where('site_id', $siteId)
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            throw $e;
        }
    }

    protected function updateMissingOrImprovedFields(
        Customer $customer,
        ?string $externalId,
        ?string $normalizedPhone,
        ?string $rawPhone,
        ?string $name,
        ?string $email,
        ?string $address
    ): void {
        $updateData = [];

        if ($externalId && empty($customer->external_id)) {
            $updateData['external_id'] = $externalId;
        }

        $phoneToSet = $normalizedPhone ?: $rawPhone;
        if ($phoneToSet && empty($customer->phone)) {
            $updateData['phone'] = $phoneToSet;
        } elseif ($normalizedPhone && $customer->phone !== $normalizedPhone && $customer->phone === ('+'.$normalizedPhone)) {
            $updateData['phone'] = $normalizedPhone;
        }

        if ($name && (! $this->isPlaceholderName($name) || $this->isPlaceholderName($customer->name))) {
            $updateData['name'] = $name;
        }

        if ($email) {
            $updateData['email'] = $email;
        }

        if ($address) {
            $updateData['address'] = $address;
        }

        if (! empty($updateData)) {
            $customer->update($updateData);
        }
    }

    public function normalizePhone(?string $phone): ?string
    {
        return PhoneNumber::normalize($phone);
    }

    protected function isPlaceholderName(?string $name): bool
    {
        if ($name === null) {
            return true;
        }

        $trimmed = trim($name);
        if ($trimmed === '') {
            return true;
        }

        $lower = mb_strtolower($trimmed);

        if (in_array($lower, ['клиент', 'клиент сайта', 'заказ с сайта', 'без имени', 'покупатель', 'не указано', '—', '-'], true)) {
            return true;
        }

        return (bool) preg_match('/^клиент\s*(\+?\d+)?$/u', $lower);
    }
}
