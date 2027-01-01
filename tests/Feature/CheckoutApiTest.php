<?php

namespace Tests\Feature;

use App\Models\CustomerAddress;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutApiTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): User
    {
        return User::factory()->create();
    }

    private function addressFor(User $user): CustomerAddress
    {
        return CustomerAddress::create([
            'user_id' => $user->id,
            'recipient_name' => 'مشتری آزمایشی',
            'phone' => '09120000000',
            'province' => 'اصفهان',
            'city' => 'اصفهان',
            'address_line' => 'خیابان نمونه، پلاک ۱',
            'postal_code' => '1234567890',
            'is_default' => true,
        ]);
    }

    private function purchasableVariant(int $quantity = 10, bool $active = true): ProductVariant
    {
        $product = Product::create([
            'name' => 'گوشی آزمایشی',
            'slug' => 'test-phone-'.uniqid(),
            'price' => 900000,
            'stock' => $quantity,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'مشکی',
            'sku' => 'SKU-'.uniqid(),
            'price' => 1250000,
            'is_active' => $active,
        ]);
        $warehouse = Warehouse::query()->where('code', 'MAIN')->firstOrFail();
        Inventory::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
            'reserved_quantity' => 0,
        ]);

        return $variant;
    }

    public function test_customer_can_checkout_and_server_calculates_price_and_reserves_stock(): void
    {
        $user = $this->customer();
        $address = $this->addressFor($user);
        $variant = $this->purchasableVariant(8);

        $response = $this->actingAs($user, 'sanctum')->withHeader('Idempotency-Key', 'checkout-test-key-001')
            ->postJson('/api/checkout', [
                'address_id' => $address->id,
                'items' => [[
                    'variant_id' => $variant->id,
                    'quantity' => 2,
                    'price' => 1,
                ]],
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.subtotal', 2500000)
            ->assertJsonPath('data.total', 2500000)
            ->assertJsonPath('data.items.0.unit_price', 1250000)
            ->assertJsonPath('data.items.0.line_total', 2500000);

        $this->assertDatabaseHas('inventory', [
            'product_variant_id' => $variant->id,
            'quantity' => 8,
            'reserved_quantity' => 2,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_variant_id' => $variant->id,
            'type' => 'reservation',
            'quantity' => 2,
            'reference_type' => Order::class,
        ]);
    }

    public function test_checkout_applies_shipping_fee_from_server_configuration(): void
    {
        config()->set('checkout.shipping_fee', 25000);
        $user = $this->customer();
        $address = $this->addressFor($user);
        $variant = $this->purchasableVariant(5);

        $this->actingAs($user, 'sanctum')->withHeader('Idempotency-Key', 'checkout-shipping-test')
            ->postJson('/api/checkout', [
                'address_id' => $address->id,
                'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
                'shipping_fee' => 1,
            ])->assertCreated()
            ->assertJsonPath('data.subtotal', 1250000)
            ->assertJsonPath('data.shipping_fee', 25000)
            ->assertJsonPath('data.total', 1275000);
    }

    public function test_checkout_rejects_insufficient_stock_without_creating_order(): void
    {
        $user = $this->customer();
        $address = $this->addressFor($user);
        $variant = $this->purchasableVariant(2);

        $this->actingAs($user, 'sanctum')->withHeader('Idempotency-Key', 'checkout-test-key-002')
            ->postJson('/api/checkout', [
                'address_id' => $address->id,
                'items' => [['variant_id' => $variant->id, 'quantity' => 3]],
            ])->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('inventory', [
            'product_variant_id' => $variant->id,
            'quantity' => 2,
            'reserved_quantity' => 0,
        ]);
    }

    public function test_checkout_rejects_an_address_owned_by_another_customer(): void
    {
        $user = $this->customer();
        $foreignAddress = $this->addressFor($this->customer());
        $variant = $this->purchasableVariant();

        $this->actingAs($user, 'sanctum')->withHeader('Idempotency-Key', 'checkout-test-key-003')
            ->postJson('/api/checkout', [
                'address_id' => $foreignAddress->id,
                'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
            ])->assertNotFound();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_rejects_inactive_variant(): void
    {
        $user = $this->customer();
        $address = $this->addressFor($user);
        $variant = $this->purchasableVariant(5, false);

        $this->actingAs($user, 'sanctum')->withHeader('Idempotency-Key', 'checkout-test-key-004')
            ->postJson('/api/checkout', [
                'address_id' => $address->id,
                'items' => [['variant_id' => $variant->id, 'quantity' => 1]],
            ])->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_repeating_same_idempotency_key_returns_existing_order_without_double_reservation(): void
    {
        $user = $this->customer();
        $address = $this->addressFor($user);
        $variant = $this->purchasableVariant(5);
        $payload = [
            'address_id' => $address->id,
            'items' => [['variant_id' => $variant->id, 'quantity' => 2]],
        ];

        $first = $this->actingAs($user, 'sanctum')->withHeader('Idempotency-Key', 'checkout-test-key-005')
            ->postJson('/api/checkout', $payload)->assertCreated();
        $second = $this->withHeader('Idempotency-Key', 'checkout-test-key-005')
            ->postJson('/api/checkout', $payload)->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('inventory', [
            'product_variant_id' => $variant->id,
            'reserved_quantity' => 2,
        ]);
    }

    public function test_customer_can_cancel_unpaid_order_and_release_reserved_stock(): void
    {
        $user = $this->customer();
        $address = $this->addressFor($user);
        $variant = $this->purchasableVariant(5);

        $created = $this->actingAs($user, 'sanctum')->withHeader('Idempotency-Key', 'checkout-cancel-test-001')
            ->postJson('/api/checkout', [
                'address_id' => $address->id,
                'items' => [['variant_id' => $variant->id, 'quantity' => 3]],
            ])->assertCreated();
        $orderId = $created->json('data.id');

        $this->postJson("/api/orders/{$orderId}/cancel")->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'status' => Order::STATUS_CANCELLED,
        ]);
        $this->assertDatabaseHas('inventory', [
            'product_variant_id' => $variant->id,
            'quantity' => 5,
            'reserved_quantity' => 0,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'product_variant_id' => $variant->id,
            'type' => 'reservation_release',
            'quantity' => 3,
            'reference_type' => Order::class,
            'reference_id' => $orderId,
        ]);
    }


    public function test_checkout_does_not_sell_quarantined_stock(): void
    {
        $user = $this->customer();
        $address = $this->addressFor($user);
        $variant = $this->purchasableVariant(5);
        $variant->inventories()->update(['quarantined_quantity' => 4]);

        $this->actingAs($user, 'sanctum')->withHeader('Idempotency-Key', 'checkout-quarantine-test')
            ->postJson('/api/checkout', [
                'address_id' => $address->id,
                'items' => [['variant_id' => $variant->id, 'quantity' => 2]],
            ])->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('inventory', [
            'product_variant_id' => $variant->id,
            'quantity' => 5,
            'reserved_quantity' => 0,
            'quarantined_quantity' => 4,
        ]);
    }


    public function test_available_quantity_excludes_reserved_and_quarantined_stock(): void
    {
        $variant = $this->purchasableVariant(10);
        $inventory = Inventory::query()
            ->where('product_variant_id', $variant->id)
            ->firstOrFail();

        $inventory->update([
            'reserved_quantity' => 2,
            'quarantined_quantity' => 3,
        ]);

        $this->assertSame(5, $inventory->fresh()->available_quantity);
    }

}
