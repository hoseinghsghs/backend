<?php

namespace Tests\Feature;

use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_address_belongs_to_a_user(): void
    {
        $user = User::factory()->create();
        $address = CustomerAddress::create([
            'user_id' => $user->id,
            'title' => 'خانه',
            'recipient_name' => 'مشتری آزمایشی',
            'phone' => '09120000000',
            'province' => 'اصفهان',
            'city' => 'اصفهان',
            'address_line' => 'خیابان نمونه، پلاک ۱',
            'postal_code' => '1234567890',
            'is_default' => true,
        ]);

        $this->assertTrue($address->user->is($user));
        $this->assertTrue($user->addresses()->whereKey($address->id)->exists());
    }

    public function test_order_items_keep_product_and_price_snapshots(): void
    {
        $user = User::factory()->create();
        $product = Product::create([
            'name' => 'محصول آزمایشی سفارش',
            'slug' => 'order-foundation-product',
            'price' => 150000,
            'stock' => 2,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'رنگ مشکی',
            'sku' => 'ORDER-FOUNDATION-BLACK',
            'price' => 150000,
            'is_active' => true,
        ]);
        $order = Order::create([
            'user_id' => $user->id,
            'order_number' => 'ORD-20270101-TEST0001',
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => Order::PAYMENT_UNPAID,
            'subtotal' => 300000,
            'discount_total' => 0,
            'shipping_fee' => 0,
            'total' => 300000,
            'currency' => 'IRT',
            'recipient_name' => 'مشتری آزمایشی',
            'recipient_phone' => '09120000000',
            'province' => 'اصفهان',
            'city' => 'اصفهان',
            'address_line' => 'خیابان نمونه',
        ]);
        $item = $order->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'product_name' => 'محصول آزمایشی سفارش',
            'variant_name' => 'رنگ مشکی',
            'sku' => 'ORDER-FOUNDATION-BLACK',
            'unit_price' => 150000,
            'quantity' => 2,
            'line_total' => 300000,
        ]);

        $product->update(['name' => 'نام جدید محصول']);
        $variant->update(['price' => 175000]);

        $this->assertSame('محصول آزمایشی سفارش', $item->fresh()->product_name);
        $this->assertSame(150000, $item->fresh()->unit_price);
        $this->assertTrue($order->fresh()->user->is($user));
        $this->assertSame(2, $order->fresh()->items->first()->quantity);
    }
}
