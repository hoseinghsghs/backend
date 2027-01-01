<?php

namespace Tests\Feature;

use App\Models\CustomerAddress;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class CheckoutReservationExpiryTest extends TestCase
{
    use RefreshDatabase;

    private function checkoutOrder(User $user, ProductVariant $variant, string $key): Order
    {
        $address = CustomerAddress::create([
            'user_id' => $user->id,
            'recipient_name' => 'مشتری آزمایشی',
            'phone' => '09120000000',
            'province' => 'اصفهان',
            'city' => 'اصفهان',
            'address_line' => 'خیابان نمونه',
            'postal_code' => '1234567890',
            'is_default' => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')->withHeader('Idempotency-Key', $key)
            ->postJson('/api/checkout', [
                'address_id' => $address->id,
                'items' => [['variant_id' => $variant->id, 'quantity' => 2]],
            ])->assertCreated();

        return Order::query()->findOrFail($response->json('data.id'));
    }

    private function variantWithStock(): ProductVariant
    {
        $product = Product::create([
            'name' => 'گوشی آزمایشی',
            'slug' => 'expiry-test-'.uniqid(),
            'price' => 500000,
            'stock' => 6,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'مدل اصلی',
            'sku' => 'EXP-'.uniqid(),
            'price' => 500000,
            'is_active' => true,
        ]);
        $warehouse = Warehouse::query()->where('code', 'MAIN')->firstOrFail();
        Inventory::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => 6,
            'reserved_quantity' => 0,
            'quarantined_quantity' => 0,
        ]);
        return $variant;
    }

    public function test_expired_unpaid_order_is_cancelled_and_reserved_stock_is_released_once(): void
    {
        $user = User::factory()->create();
        $variant = $this->variantWithStock();
        $order = $this->checkoutOrder($user, $variant, 'expiry-test-key-001');
        $this->assertNotNull($order->reservation_expires_at);

        $order->update(['reservation_expires_at' => now()->subMinute()]);

        Artisan::call('orders:expire-reservations');

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(0, (int) Inventory::query()->where('product_variant_id', $variant->id)->value('reserved_quantity'));
        $this->assertSame(1, InventoryMovement::query()->where('reference_type', Order::class)
            ->where('reference_id', $order->id)->where('type', 'reservation_release')->count());

        Artisan::call('orders:expire-reservations');

        $this->assertSame(1, InventoryMovement::query()->where('reference_type', Order::class)
            ->where('reference_id', $order->id)->where('type', 'reservation_release')->count());
        $this->assertSame(0, (int) Inventory::query()->where('product_variant_id', $variant->id)->value('reserved_quantity'));
    }

    public function test_expiry_does_not_release_stock_while_bank_redirect_may_still_be_used(): void
    {
        $user = User::factory()->create();
        $variant = $this->variantWithStock();
        $order = $this->checkoutOrder($user, $variant, 'expiry-test-key-002');
        $order->update(['reservation_expires_at' => now()->subMinute()]);

        PaymentAttempt::create([
            'order_id' => $order->id,
            'gateway' => PaymentAttempt::GATEWAY_MELLAT,
            'status' => PaymentAttempt::STATUS_REDIRECT_READY,
            'amount_toman' => $order->total,
            'amount_rial' => $order->total * 10,
            'merchant_order_id' => 123456,
            'gateway_token' => 'pending-bank-token',
            'idempotency_key' => 'expiry-payment-key',
        ]);

        Artisan::call('orders:expire-reservations');

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->fresh()->status);
        $this->assertSame(2, (int) Inventory::query()->where('product_variant_id', $variant->id)->value('reserved_quantity'));
        $this->assertSame(0, InventoryMovement::query()->where('reference_type', Order::class)
            ->where('reference_id', $order->id)->where('type', 'reservation_release')->count());
    }

    public function test_customer_cannot_cancel_order_while_bank_redirect_is_active(): void
    {
        $user = User::factory()->create();
        $variant = $this->variantWithStock();
        $order = $this->checkoutOrder($user, $variant, 'expiry-test-key-003');

        PaymentAttempt::create([
            'order_id' => $order->id,
            'gateway' => PaymentAttempt::GATEWAY_MELLAT,
            'status' => PaymentAttempt::STATUS_REDIRECT_READY,
            'amount_toman' => $order->total,
            'amount_rial' => $order->total * 10,
            'merchant_order_id' => 123457,
            'gateway_token' => 'active-bank-token',
            'idempotency_key' => 'expiry-payment-key-2',
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/orders/'.$order->id.'/cancel')
            ->assertUnprocessable();

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->fresh()->status);
        $this->assertSame(2, (int) Inventory::query()->where('product_variant_id', $variant->id)->value('reserved_quantity'));
    }
}
