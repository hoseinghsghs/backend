<?php

namespace Tests\Feature;

use App\Livewire\Admin\Returns\Show as ReturnShow;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Orders\OrderReturnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrderReturnWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function deliveredOrder(User $user, int $quantity = 2, int $discount = 0): array
    {
        $product = Product::create(['name' => 'محصول مرجوعی آزمایشی', 'slug' => 'return-test-'.uniqid(),
            'price' => 200000, 'stock' => 0, 'is_active' => true]);
        $variant = ProductVariant::create(['product_id' => $product->id, 'name' => 'مدل اصلی',
            'sku' => 'RET-'.uniqid(), 'price' => 200000, 'is_active' => true]);
        $order = Order::create([
            'user_id' => $user->id, 'order_number' => 'RET-ORD-'.uniqid(),
            'status' => Order::STATUS_DELIVERED, 'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => 200000 * $quantity, 'discount_total' => $discount, 'shipping_fee' => 0,
            'total' => (200000 * $quantity) - $discount, 'currency' => 'IRT',
            'recipient_name' => 'مشتری تست', 'recipient_phone' => '09120000000',
            'province' => 'اصفهان', 'city' => 'اصفهان', 'address_line' => 'نشانی آزمایشی',
            'placed_at' => now()->subDays(2), 'paid_at' => now()->subDays(2), 'delivered_at' => now()->subDay(),
        ]);
        $item = OrderItem::create([
            'order_id' => $order->id, 'product_id' => $product->id, 'product_variant_id' => $variant->id,
            'product_name' => $product->name, 'variant_name' => $variant->name, 'sku' => $variant->sku,
            'unit_price' => 200000, 'quantity' => $quantity, 'line_total' => 200000 * $quantity,
        ]);
        return [$order, $item, $variant];
    }

    public function test_customer_can_request_return_for_own_delivered_order(): void
    {
        $customer = User::factory()->create();
        [$order, $item] = $this->deliveredOrder($customer);
        $this->actingAs($customer)->postJson('/api/orders/'.$order->id.'/returns', [
            'reason' => 'کالا با توضیحات مطابقت ندارد',
            'items' => [['order_item_id' => $item->id, 'quantity' => 1, 'reason' => 'رنگ متفاوت است']],
        ])->assertCreated()->assertJsonPath('data.refund_amount', 200000);
        $this->assertDatabaseHas('order_returns', [
            'order_id' => $order->id, 'user_id' => $customer->id, 'status' => OrderReturn::STATUS_REQUESTED,
        ]);
    }

    public function test_return_refund_amount_accounts_for_order_discount(): void
    {
        $customer = User::factory()->create();
        [$order, $item] = $this->deliveredOrder($customer, 2, 20000);
        $return = app(OrderReturnService::class)->request($order, $customer->id, [
            ['order_item_id' => $item->id, 'quantity' => 1],
        ], 'ایراد کالا');
        $this->assertSame(190000, $return->refund_amount);
    }

    public function test_customer_cannot_request_more_than_purchased_quantity(): void
    {
        $customer = User::factory()->create();
        [$order, $item] = $this->deliveredOrder($customer);
        $this->actingAs($customer)->postJson('/api/orders/'.$order->id.'/returns', [
            'reason' => 'مرجوعی', 'items' => [['order_item_id' => $item->id, 'quantity' => 2]],
        ])->assertCreated();
        $this->actingAs($customer)->postJson('/api/orders/'.$order->id.'/returns', [
            'reason' => 'درخواست تکراری', 'items' => [['order_item_id' => $item->id, 'quantity' => 1]],
        ])->assertUnprocessable();
    }

    public function test_returned_goods_are_quarantined_and_refund_is_recorded_with_reference(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        [$order, $item, $variant] = $this->deliveredOrder($customer);
        $return = app(OrderReturnService::class)->request($order, $customer->id, [
            ['order_item_id' => $item->id, 'quantity' => 1],
        ], 'ایراد کالا');
        Livewire::actingAs($admin)->test(ReturnShow::class, ['returnId' => $return->id])
            ->call('review', true)->assertHasNoErrors();

        $warehouse = Warehouse::query()->where('code', 'MAIN')->firstOrFail();
        $inventory = Inventory::create([
            'warehouse_id' => $warehouse->id, 'product_variant_id' => $variant->id,
            'quantity' => 5, 'reserved_quantity' => 0, 'quarantined_quantity' => 0,
        ]);
        Livewire::actingAs($admin)->test(ReturnShow::class, ['returnId' => $return->id])
            ->call('markReceived')->assertHasNoErrors();
        $this->assertDatabaseHas('inventory', ['id' => $inventory->id, 'quantity' => 6, 'quarantined_quantity' => 1]);

        $this->assertSame(5, $inventory->fresh()->available_quantity);

        Livewire::actingAs($admin)->test(ReturnShow::class, ['returnId' => $return->id])
            ->set('refundReference', 'BANK-REF-2027-001')->call('markRefunded')->assertHasNoErrors();
        $this->assertDatabaseHas('order_returns', [
            'id' => $return->id, 'refund_status' => OrderReturn::REFUND_REFUNDED,
            'refund_reference' => 'BANK-REF-2027-001',
        ]);
    }

    public function test_customer_cannot_read_another_customers_return_request(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        [$order, $item] = $this->deliveredOrder($owner);
        $return = app(OrderReturnService::class)->request($order, $owner->id, [
            ['order_item_id' => $item->id, 'quantity' => 1],
        ], 'ایراد');
        $this->actingAs($other)->getJson('/api/returns/'.$return->id)->assertNotFound();
    }
}
