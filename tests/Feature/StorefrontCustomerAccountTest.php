<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(User $user, string $number): Order
    {
        return Order::create([
            'user_id' => $user->id,
            'order_number' => $number,
            'status' => Order::STATUS_DELIVERED,
            'payment_status' => Order::PAYMENT_PAID,
            'subtotal' => 500000,
            'discount_total' => 0,
            'shipping_fee' => 0,
            'total' => 500000,
            'currency' => 'IRT',
            'recipient_name' => 'مشتری',
            'recipient_phone' => '09120000000',
            'province' => 'اصفهان',
            'city' => 'اصفهان',
            'address_line' => 'خیابان نمونه',
            'placed_at' => now()->subDays(2),
            'paid_at' => now()->subDays(2),
            'delivered_at' => now()->subDay(),
        ]);
    }

    public function test_customer_can_view_their_order_history(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user, 'WEB-ORDER-1001');

        $this->actingAs($user)->get(route('store.account.orders'))
            ->assertOk()->assertSee('WEB-ORDER-1001');
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $order = $this->makeOrder($owner, 'WEB-ORDER-1002');

        $this->actingAs($other)->get(route('store.account.orders.show', $order->id))
            ->assertNotFound();
    }

    public function test_guest_is_redirected_to_login_for_account_pages(): void
    {
        $this->get(route('store.account.orders'))->assertRedirect(route('login'));
        $this->get(route('store.account.returns'))->assertRedirect(route('login'));
    }
}
