<?php

namespace Tests\Feature;

use App\Contracts\Payments\MellatGateway;
use App\Livewire\Admin\Orders\Index as OrdersIndex;
use App\Livewire\Admin\Orders\Show as OrderShow;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentAttempt;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\TestCase;

class ReconciliationFakeMellatGateway implements MellatGateway
{
    public int $verifyCalls = 0;
    public int $settleCalls = 0;
    public string $verifyResult = '0';
    public string $settleResult = '0';

    public function requestPayment(int $amountInRials, int $orderId, string $callbackUrl): string
    {
        return 'fake-ref';
    }

    public function verifyPayment(int $orderId, int $saleOrderId, int $saleReferenceId): string
    {
        $this->verifyCalls++;

        return $this->verifyResult;
    }

    public function settlePayment(int $orderId, int $saleOrderId, int $saleReferenceId): string
    {
        $this->settleCalls++;

        return $this->settleResult;
    }

    public function startPayUrl(): string
    {
        return 'https://gateway.example.test/startpay';
    }
}

class OrderAdminAndReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'admin'])->save();

        return $user;
    }

    private function order(User $user, string $status = Order::STATUS_PAID): Order
    {
        return Order::create([
            'user_id' => $user->id,
            'order_number' => 'ORD-TEST-'.uniqid(),
            'status' => $status,
            'payment_status' => $status === Order::STATUS_PAID ? Order::PAYMENT_PAID : Order::PAYMENT_PENDING,
            'subtotal' => 100000,
            'discount_total' => 0,
            'shipping_fee' => 0,
            'total' => 100000,
            'currency' => 'IRT',
            'recipient_name' => 'مشتری تست',
            'recipient_phone' => '09120000000',
            'province' => 'اصفهان',
            'city' => 'اصفهان',
            'address_line' => 'نشانی آزمایشی',
            'placed_at' => now(),
        ]);
    }

    public function test_admin_can_view_order_list_and_order_details(): void
    {
        $admin = $this->admin();
        $order = $this->order(User::factory()->create());

        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk()->assertSee($order->order_number);
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('جزئیات سفارش');
    }

    public function test_customer_cannot_open_admin_orders(): void
    {
        $customer = User::factory()->create();
        $customer->forceFill(['role' => 'customer'])->save();

        $this->actingAs($customer)->get(route('admin.orders.index'))->assertForbidden();
    }

    public function test_admin_shipment_deducts_physical_and_reserved_inventory_once(): void
    {
        $admin = $this->admin();
        $customer = User::factory()->create();
        $order = $this->order($customer, Order::STATUS_PROCESSING);
        $product = Product::create([
            'name' => 'محصول آزمایشی ارسال',
            'slug' => 'shipment-test-product',
            'price' => 100000,
            'stock' => 10,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'مشکی',
            'sku' => 'SHIP-TEST-001',
            'price' => 100000,
            'is_active' => true,
        ]);
        $warehouse = Warehouse::query()->where('code', 'MAIN')->firstOrFail();
        $inventory = Inventory::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => 10,
            'reserved_quantity' => 2,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => $product->name,
            'variant_name' => $variant->name,
            'sku' => $variant->sku,
            'unit_price' => 100000,
            'quantity' => 2,
            'line_total' => 200000,
        ]);
        InventoryMovement::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'type' => 'reservation',
            'quantity' => 2,
            'reference_type' => Order::class,
            'reference_id' => $order->id,
        ]);

        Livewire::actingAs($admin)->test(OrderShow::class, ['order' => $order->id])
            ->set('trackingCode', 'POST-123456')
            ->call('advance', Order::STATUS_SHIPPED)
            ->assertHasNoErrors();

        $this->assertSame(Order::STATUS_SHIPPED, $order->fresh()->status);
        $this->assertSame('POST-123456', $order->fresh()->tracking_code);
        $this->assertDatabaseHas('inventory', ['id' => $inventory->id, 'quantity' => 8, 'reserved_quantity' => 0]);
        $this->assertDatabaseHas('inventory_movements', [
            'reference_type' => Order::class,
            'reference_id' => $order->id,
            'type' => 'sale',
            'quantity' => 2,
        ]);
    }

    public function test_admin_cannot_ship_without_tracking_code_or_reservation(): void
    {
        $admin = $this->admin();
        $order = $this->order(User::factory()->create(), Order::STATUS_PROCESSING);

        Livewire::actingAs($admin)->test(OrderShow::class, ['order' => $order->id])
            ->call('advance', Order::STATUS_SHIPPED)
            ->assertHasErrors('trackingCode')
            ->set('trackingCode', 'TRACK-INVALID')
            ->call('advance', Order::STATUS_SHIPPED)
            ->assertHasErrors('status');

        $this->assertSame(Order::STATUS_PROCESSING, $order->fresh()->status);
    }

    public function test_reconciliation_retries_verified_payment_settlement(): void
    {
        $gateway = new ReconciliationFakeMellatGateway();
        $this->app->instance(MellatGateway::class, $gateway);
        $order = $this->order(User::factory()->create(), Order::STATUS_PENDING_PAYMENT);
        $order->update(['payment_status' => Order::PAYMENT_PENDING]);
        $attempt = PaymentAttempt::create([
            'order_id' => $order->id,
            'gateway' => PaymentAttempt::GATEWAY_MELLAT,
            'status' => PaymentAttempt::STATUS_VERIFIED,
            'amount_toman' => $order->total,
            'amount_rial' => $order->total * 10,
            'merchant_order_id' => 987654321,
            'gateway_token' => 'encrypted-ref',
            'sale_order_id' => 987654321,
            'sale_reference_id' => '123456789',
            'callback_payload' => [
                'ResCode' => '0',
                'SaleOrderId' => '987654321',
                'SaleReferenceId' => '123456789',
                'FinalAmount' => (string) ($order->total * 10),
            ],
            'idempotency_key' => 'reconcile-verified-1',
        ]);

        Artisan::call('payments:reconcile');

        $this->assertSame(PaymentAttempt::STATUS_SETTLED, $attempt->fresh()->status);
        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);
        $this->assertSame(1, $gateway->settleCalls);
        $this->assertSame(0, $gateway->verifyCalls);
    }

    public function test_reconciliation_retries_callback_verification_and_settlement(): void
    {
        $gateway = new ReconciliationFakeMellatGateway();
        $this->app->instance(MellatGateway::class, $gateway);
        $order = $this->order(User::factory()->create(), Order::STATUS_PENDING_PAYMENT);
        $order->update(['payment_status' => Order::PAYMENT_PENDING]);
        $attempt = PaymentAttempt::create([
            'order_id' => $order->id,
            'gateway' => PaymentAttempt::GATEWAY_MELLAT,
            'status' => PaymentAttempt::STATUS_CALLBACK_RECEIVED,
            'amount_toman' => $order->total,
            'amount_rial' => $order->total * 10,
            'merchant_order_id' => 987654322,
            'gateway_token' => 'encrypted-ref-2',
            'callback_payload' => [
                'ResCode' => '0',
                'SaleOrderId' => '987654322',
                'SaleReferenceId' => '123456790',
                'FinalAmount' => (string) ($order->total * 10),
            ],
            'idempotency_key' => 'reconcile-callback-1',
        ]);

        Artisan::call('payments:reconcile');

        $this->assertSame(PaymentAttempt::STATUS_SETTLED, $attempt->fresh()->status);
        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);
        $this->assertSame(1, $gateway->verifyCalls);
        $this->assertSame(1, $gateway->settleCalls);
    }

    public function test_reconciliation_recovers_stale_settling_attempt(): void {
        $gateway = new ReconciliationFakeMellatGateway();
        $this->app->instance(MellatGateway::class, $gateway);
        $order = $this->order(User::factory()->create(), Order::STATUS_PENDING_PAYMENT);
        $order->update(['payment_status' => Order::PAYMENT_PENDING]);
        $attempt = PaymentAttempt::create([
            'order_id' => $order->id,
            'gateway' => PaymentAttempt::GATEWAY_MELLAT,
            'status' => PaymentAttempt::STATUS_SETTLING,
            'amount_toman' => $order->total,
            'amount_rial' => $order->total * 10,
            'merchant_order_id' => 987654323,
            'gateway_token' => 'encrypted-ref-3',
            'sale_order_id' => 987654323,
            'sale_reference_id' => '123456791',
            'callback_payload' => [
                'ResCode' => '0',
                'SaleOrderId' => '987654323',
                'SaleReferenceId' => '123456791',
                'FinalAmount' => (string) ($order->total * 10),
            ],
            'idempotency_key' => 'reconcile-stale-settling',
        ]);
        $attempt->forceFill(['updated_at' => now()->subMinutes(20)])->save();

        Artisan::call('payments:reconcile', ['--stale-minutes' => 5]);

        $this->assertSame(PaymentAttempt::STATUS_SETTLED, $attempt->fresh()->status);
        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);
        $this->assertSame(1, $gateway->settleCalls);
    }

}
