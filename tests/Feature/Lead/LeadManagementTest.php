<?php

namespace Tests\Feature\Lead;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LeadManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_list_leads_with_eager_loaded_relations(): void
    {
        $site = Site::create([
            'name' => 'Online Shop',
            'domain' => 'shop.test',
            'token' => 'token-test-123456789012345',
            'is_active' => true,
        ]);

        $manager = User::create([
            'system_name' => 'Manager Kate',
            'telegram_user_id' => 999111,
            'role' => UserRole::MANAGER,
            'is_active' => true,
        ]);

        Lead::create([
            'site_id' => $site->id,
            'manager_id' => $manager->id,
            'type' => LeadType::CALLBACK,
            'status' => LeadStatus::NEW,
            'name' => 'John Doe',
            'phone' => '+375291234567',
        ]);

        $response = $this->actingAs($manager)
            ->getJson('/api/leads?page=1');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'phone',
                        'site',
                        'manager' => [
                            'id',
                            'system_name',
                        ],
                    ],
                ],
            ]);
    }

    public function test_convert_to_order_idempotent_and_prevents_duplicate_orders(): void
    {
        $site = Site::create([
            'name' => 'Online Shop',
            'domain' => 'shop.test',
            'token' => 'token-test-123456789012345',
            'is_active' => true,
        ]);

        $manager = User::create([
            'system_name' => 'Manager Kate',
            'telegram_user_id' => 999111,
            'role' => UserRole::MANAGER,
            'is_active' => true,
        ]);

        $lead = Lead::create([
            'site_id' => $site->id,
            'type' => LeadType::CALLBACK,
            'status' => LeadStatus::NEW,
            'name' => 'John Doe',
            'phone' => '+375291234567',
        ]);

        $firstResponse = $this->actingAs($manager)
            ->postJson("/api/leads/{$lead->id}/convert-to-order");

        $firstResponse->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        $orderId = $firstResponse->json('order_id');
        $this->assertNotNull($orderId);

        // Second attempt on already converted lead
        $secondResponse = $this->actingAs($manager)
            ->postJson("/api/leads/{$lead->id}/convert-to-order");

        $secondResponse->assertOk()
            ->assertJson([
                'success' => true,
                'order_id' => $orderId,
                'message' => 'Заказ уже был создан ранее',
            ]);

        $this->assertEquals(1, Order::count());
    }

    public function test_incoming_lead_deduplicates_by_email_when_phone_is_absent(): void
    {
        $site = Site::create([
            'name' => 'Online Shop',
            'domain' => 'shop.test',
            'api_token' => (string) Str::uuid(),
            'is_active' => true,
        ]);

        $payload = [
            'type' => 'question',
            'client_name' => 'Anna',
            'client_email' => 'anna@example.com',
            'message' => 'First message',
        ];

        $res1 = $this->withHeader('X-API-Token', $site->api_token)
            ->postJson('/api/leads/incoming', $payload);

        $res1->assertStatus(202)
            ->assertJson(['status' => 'accepted']);

        // Immediate duplicate request with same email and type
        $res2 = $this->withHeader('X-API-Token', $site->api_token)
            ->postJson('/api/leads/incoming', $payload);

        $res2->assertStatus(202)
            ->assertJson([
                'duplicate' => true,
                'message' => 'Duplicate lead ignored',
            ]);
    }

    public function test_lead_lifecycle_is_recorded_in_audit_logs(): void
    {
        $site = Site::create([
            'name' => 'Online Shop',
            'domain' => 'shop.test',
            'api_token' => (string) Str::uuid(),
            'is_active' => true,
        ]);

        $manager = User::create([
            'system_name' => 'Manager Kate',
            'telegram_user_id' => 999111,
            'role' => UserRole::MANAGER,
            'is_active' => true,
        ]);

        $owner = User::create([
            'system_name' => 'Owner Ivan',
            'telegram_user_id' => 999222,
            'role' => UserRole::OWNER,
            'is_active' => true,
        ]);

        // Create lead
        $lead = Lead::create([
            'site_id' => $site->id,
            'type' => LeadType::CALLBACK,
            'status' => LeadStatus::NEW,
            'name' => 'John Doe',
            'phone' => '+375291234567',
        ]);

        $this->assertDatabaseHas('action_logs', [
            'lead_id' => $lead->id,
            'action_type' => 'create',
            'field_name' => 'lead',
        ]);

        // Update lead status
        $this->actingAs($manager)
            ->patchJson("/api/leads/{$lead->id}", [
                'status' => 'in_progress',
            ])
            ->assertOk();

        $this->assertDatabaseHas('action_logs', [
            'lead_id' => $lead->id,
            'action_type' => 'status_change',
            'field_name' => 'status',
            'old_value' => 'Новая',
            'new_value' => 'В работе',
        ]);

        // Delete lead
        $this->actingAs($manager)
            ->deleteJson("/api/leads/{$lead->id}")
            ->assertOk();

        $this->assertDatabaseHas('action_logs', [
            'action_type' => 'delete',
            'field_name' => 'lead',
        ]);

        // Verify owner sees lead actions in audit API
        $res = $this->actingAs($owner)
            ->getJson('/api/audit/logs');

        $res->assertOk();
        $logs = collect($res->json('logs'));
        $leadLogs = $logs->where('field_name', 'lead');
        $this->assertNotEmpty($leadLogs);
    }

    public function test_incoming_back_in_stock_lead_with_contact_field_and_product_variant_resolution(): void
    {
        config()->set('queue.default', 'sync');

        $rawToken = (string) Str::uuid();
        $site = Site::create([
            'name' => 'Online Shop',
            'domain' => 'shop.test',
            'api_token' => $rawToken,
            'is_active' => true,
        ]);

        $product = Product::create([
            'site_id' => $site->id,
            'external_id' => 'ext-prod-1',
            'name' => 'Зимняя куртка',
            'sku' => 'JKT-01',
            'price' => 0,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'external_id' => 'ext-var-1',
            'sku' => 'JKT-01-BLK-M',
            'title' => 'Чёрный / M',
            'price' => null,
        ]);

        $response = $this->withHeader('X-API-Token', $rawToken)
            ->postJson('/api/leads/incoming', [
                'type' => 'back_in_stock',
                'contact' => 'Notify.User@example.com',
                'external_customer_id' => 'user-77',
                'external_variant_id' => 'ext-var-1',
                'quantity' => 2,
                'client_ip' => '10.0.'.random_int(1, 254).'.'.random_int(1, 254),
                'fingerprint' => (string) Str::uuid(),
            ]);

        $response->assertStatus(202)
            ->assertJson(['status' => 'accepted']);

        $lead = Lead::where('site_id', $site->id)->firstOrFail();

        $this->assertSame(LeadType::BACK_IN_STOCK, $lead->type);
        $this->assertSame('notify.user@example.com', $lead->email);
        $this->assertNull($lead->phone);
        $this->assertSame($product->id, $lead->product_id);
        $this->assertSame($variant->id, $lead->product_variant_id);
        $this->assertSame('Зимняя куртка', $lead->product_name);
        $this->assertSame('JKT-01-BLK-M', $lead->product_sku);
        $this->assertSame('Чёрный / M', $lead->variant_title);
        $this->assertSame(2, $lead->quantity);
        $this->assertSame('user-77', $lead->customer?->external_id);
    }

    public function test_incoming_product_leads_deduplicate_per_product_variant(): void
    {
        config()->set('queue.default', 'sync');

        $rawToken = (string) Str::uuid();
        $site = Site::create([
            'name' => 'Online Shop',
            'domain' => 'shop.test',
            'api_token' => $rawToken,
            'is_active' => true,
        ]);

        $product = Product::create([
            'site_id' => $site->id,
            'external_id' => 'ext-prod-2',
            'name' => 'Кроссовки',
            'sku' => 'SNK-01',
        ]);

        $variantA = ProductVariant::create([
            'product_id' => $product->id,
            'external_id' => 'ext-var-a',
            'sku' => 'SNK-01-41',
            'title' => '41',
        ]);

        $variantB = ProductVariant::create([
            'product_id' => $product->id,
            'external_id' => 'ext-var-b',
            'sku' => 'SNK-01-42',
            'title' => '42',
        ]);

        $contactPhone = '+37529'.random_int(1000000, 9999999);
        $clientIp = '10.1.'.random_int(1, 254).'.'.random_int(1, 254);
        $fp = (string) Str::uuid();

        $this->withHeader('X-API-Token', $rawToken)
            ->postJson('/api/leads/incoming', [
                'type' => 'back_in_stock',
                'contact' => $contactPhone,
                'external_variant_id' => $variantA->external_id,
                'client_ip' => $clientIp,
                'fingerprint' => $fp,
            ])
            ->assertStatus(202)
            ->assertJson(['status' => 'accepted']);

        $this->withHeader('X-API-Token', $rawToken)
            ->postJson('/api/leads/incoming', [
                'type' => 'back_in_stock',
                'contact' => $contactPhone,
                'external_variant_id' => $variantA->external_id,
                'client_ip' => $clientIp,
                'fingerprint' => $fp,
            ])
            ->assertStatus(202)
            ->assertJson(['duplicate' => true]);

        $this->withHeader('X-API-Token', $rawToken)
            ->postJson('/api/leads/incoming', [
                'type' => 'back_in_stock',
                'contact' => $contactPhone,
                'external_variant_id' => $variantB->external_id,
                'client_ip' => $clientIp,
                'fingerprint' => $fp,
            ])
            ->assertStatus(202)
            ->assertJson(['status' => 'accepted']);

        $this->assertSame(2, Lead::where('site_id', $site->id)->count());
    }

    public function test_convert_product_lead_to_order_links_product_variant_and_quantity(): void
    {
        $site = Site::create([
            'name' => 'Online Shop',
            'domain' => 'shop.test',
            'token' => 'token-test-123456789012345',
            'is_active' => true,
        ]);

        $manager = User::create([
            'system_name' => 'Manager Kate',
            'telegram_user_id' => 999112,
            'role' => UserRole::MANAGER,
            'is_active' => true,
        ]);

        $product = Product::create([
            'site_id' => $site->id,
            'name' => 'Рюкзак',
            'sku' => 'BAG-01',
            'price' => 150.00,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'BAG-01-GRY',
            'title' => 'Серый',
            'price' => 165.00,
        ]);

        $lead = Lead::create([
            'site_id' => $site->id,
            'type' => LeadType::PRICE_REQUEST,
            'status' => LeadStatus::NEW,
            'name' => 'Олег',
            'phone' => '+375291234567',
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'Рюкзак',
            'product_sku' => 'BAG-01-GRY',
            'variant_title' => 'Серый',
            'quantity' => 3,
        ]);

        $response = $this->actingAs($manager)
            ->postJson("/api/leads/{$lead->id}/convert-to-order");

        $response->assertOk()
            ->assertJson(['success' => true]);

        $order = Order::with('items')->findOrFail($response->json('order_id'));
        $this->assertSame(495.0, (float) $order->total_price);
        $this->assertCount(1, $order->items);
        $this->assertSame($product->id, $order->items[0]->product_id);
        $this->assertSame($variant->id, $order->items[0]->product_variant_id);
        $this->assertSame('Серый', $order->items[0]->variant_title);
        $this->assertSame(3, $order->items[0]->qty);
    }

    public function test_manager_can_filter_and_sort_leads(): void
    {
        $siteA = Site::create([
            'name' => 'Site A',
            'domain' => 'a.test',
            'token' => 'token-a-123456789012345',
            'is_active' => true,
        ]);

        $siteB = Site::create([
            'name' => 'Site B',
            'domain' => 'b.test',
            'token' => 'token-b-123456789012345',
            'is_active' => true,
        ]);

        $manager = User::create([
            'system_name' => 'Manager A',
            'telegram_user_id' => 999201,
            'role' => UserRole::MANAGER,
            'is_active' => true,
        ]);

        $lead1 = Lead::create([
            'site_id' => $siteA->id,
            'manager_id' => $manager->id,
            'type' => LeadType::BACK_IN_STOCK,
            'status' => LeadStatus::NEW,
            'name' => 'First',
            'phone' => '+375291000001',
        ]);

        $lead2 = Lead::create([
            'site_id' => $siteB->id,
            'manager_id' => null,
            'type' => LeadType::PRICE_REQUEST,
            'status' => LeadStatus::IN_PROGRESS,
            'name' => 'Second',
            'phone' => '+375291000002',
        ]);

        $this->actingAs($manager)
            ->getJson("/api/leads?site_id={$siteA->id}&type=back_in_stock&manager_id={$manager->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $lead1->id);

        $this->actingAs($manager)
            ->getJson('/api/leads?manager_id=none')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $lead2->id);

        $ascRes = $this->actingAs($manager)
            ->getJson('/api/leads?sort_by=id&sort_order=asc')
            ->assertOk();

        $this->assertSame([$lead1->id, $lead2->id], collect($ascRes->json('data'))->pluck('id')->all());
    }

    public function test_manager_can_complete_only_in_progress_lead_while_owner_can_complete_any(): void
    {
        $site = Site::create([
            'name' => 'Online Shop',
            'domain' => 'shop.test',
            'token' => 'token-test-123456789012345',
            'is_active' => true,
        ]);

        $manager = User::create([
            'system_name' => 'Manager Kate',
            'telegram_user_id' => 999301,
            'role' => UserRole::MANAGER,
            'is_active' => true,
        ]);

        $owner = User::create([
            'system_name' => 'Owner Max',
            'telegram_user_id' => 999302,
            'role' => UserRole::OWNER,
            'is_active' => true,
        ]);

        $newLead = Lead::create([
            'site_id' => $site->id,
            'type' => LeadType::BACK_IN_STOCK,
            'status' => LeadStatus::NEW,
            'name' => 'Client 1',
            'phone' => '+375291234501',
        ]);

        $inProgressLead = Lead::create([
            'site_id' => $site->id,
            'type' => LeadType::PRICE_REQUEST,
            'status' => LeadStatus::IN_PROGRESS,
            'name' => 'Client 2',
            'phone' => '+375291234502',
        ]);

        $this->actingAs($manager)
            ->patchJson("/api/leads/{$newLead->id}", ['status' => 'completed'])
            ->assertStatus(422);

        $this->actingAs($manager)
            ->patchJson("/api/leads/{$inProgressLead->id}", ['status' => 'completed'])
            ->assertOk()
            ->assertJsonPath('lead.status', 'completed');

        $this->actingAs($owner)
            ->patchJson("/api/leads/{$newLead->id}", ['status' => 'completed'])
            ->assertOk()
            ->assertJsonPath('lead.status', 'completed');
    }
}
