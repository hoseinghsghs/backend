<?php

namespace Tests\Feature;

use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAccountApiTest extends TestCase
{
    use RefreshDatabase;

    private function addressPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'خانه',
            'recipient_name' => 'مشتری آزمایشی',
            'phone' => '09120000000',
            'province' => 'اصفهان',
            'city' => 'اصفهان',
            'address_line' => 'خیابان نمونه، پلاک ۱',
            'postal_code' => '1234567890',
        ], $overrides);
    }

    public function test_customer_can_create_list_update_and_delete_own_addresses(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $created = $this->postJson('/api/addresses', $this->addressPayload(['is_default' => true]))
            ->assertCreated()->assertJsonPath('data.is_default', true);
        $id = $created->json('data.id');

        $this->getJson('/api/addresses')->assertOk()->assertJsonCount(1, 'data');
        $this->putJson("/api/addresses/{$id}", $this->addressPayload([
            'title' => 'محل کار',
            'is_default' => true,
        ]))->assertOk()->assertJsonPath('data.title', 'محل کار');

        $this->deleteJson("/api/addresses/{$id}")->assertOk();
        $this->getJson('/api/addresses')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_first_address_becomes_default_automatically(): void
    {
        $this->actingAs(User::factory()->create(), 'sanctum');
        $this->postJson('/api/addresses', $this->addressPayload())
            ->assertCreated()->assertJsonPath('data.is_default', true);
    }

    public function test_customer_cannot_read_or_change_another_users_address(): void
    {
        $owner = User::factory()->create();
        $address = CustomerAddress::create([
            'user_id' => $owner->id,
            ...$this->addressPayload(),
            'is_default' => true,
        ]);

        $this->actingAs(User::factory()->create(), 'sanctum');
        $this->getJson('/api/addresses')->assertOk()->assertJsonCount(0, 'data');
        $this->putJson("/api/addresses/{$address->id}", $this->addressPayload())->assertNotFound();
        $this->deleteJson("/api/addresses/{$address->id}")->assertNotFound();
    }

    public function test_customer_can_set_default_address_and_only_one_is_default(): void
    {
        $user = User::factory()->create();
        $first = CustomerAddress::create(['user_id' => $user->id, ...$this->addressPayload(), 'is_default' => true]);
        $second = CustomerAddress::create(['user_id' => $user->id, ...$this->addressPayload(['title' => 'کار']), 'is_default' => false]);

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/addresses/{$second->id}/default")->assertOk();

        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);
    }

    public function test_customer_can_only_see_own_orders(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $order = Order::create([
            'user_id' => $owner->id,
            'order_number' => 'ORD-OWNERSHIP-0001',
            'status' => Order::STATUS_PENDING_PAYMENT,
            'payment_status' => Order::PAYMENT_UNPAID,
            'subtotal' => 100000,
            'discount_total' => 0,
            'shipping_fee' => 0,
            'total' => 100000,
            'currency' => 'IRT',
            'recipient_name' => 'مشتری',
            'recipient_phone' => '09120000000',
            'province' => 'اصفهان',
            'city' => 'اصفهان',
            'address_line' => 'خیابان نمونه',
        ]);

        $this->actingAs($other, 'sanctum');
        $this->getJson('/api/orders')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/orders/{$order->id}")->assertNotFound();
    }
}
