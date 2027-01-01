<?php

namespace Tests\Feature;

use App\Livewire\Storefront\Account\Addresses as AddressesPage;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StorefrontAddressesTest extends TestCase
{
    use RefreshDatabase;

    private function address(User $user, string $title, bool $default = false): CustomerAddress
    {
        return CustomerAddress::create([
            'user_id' => $user->id,
            'title' => $title,
            'recipient_name' => 'مشتری',
            'phone' => '09120000000',
            'province' => 'اصفهان',
            'city' => 'اصفهان',
            'address_line' => 'خیابان نمونه',
            'is_default' => $default,
        ]);
    }

    public function test_customer_can_create_address_and_first_address_becomes_default(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(AddressesPage::class)
            ->set('title', 'خانه')
            ->set('recipientName', 'مشتری')
            ->set('phone', '09120000000')
            ->set('province', 'اصفهان')
            ->set('city', 'اصفهان')
            ->set('addressLine', 'خیابان نمونه، پلاک ۱')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('customer_addresses', [
            'user_id' => $user->id,
            'title' => 'خانه',
            'is_default' => true,
        ]);
    }

    public function test_customer_can_change_default_and_delete_own_address(): void
    {
        $user = User::factory()->create();
        $first = $this->address($user, 'خانه', true);
        $second = $this->address($user, 'محل کار');

        Livewire::actingAs($user)->test(AddressesPage::class)
            ->call('setDefault', $second->id)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('customer_addresses', ['id' => $first->id, 'is_default' => false]);
        $this->assertDatabaseHas('customer_addresses', ['id' => $second->id, 'is_default' => true]);

        Livewire::actingAs($user)->test(AddressesPage::class)
            ->call('delete', $second->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('customer_addresses', ['id' => $second->id]);
        $this->assertDatabaseHas('customer_addresses', ['id' => $first->id, 'is_default' => true]);
    }

    public function test_customer_cannot_edit_another_customers_address(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $address = $this->address($owner, 'خصوصی');

        Livewire::actingAs($other)->test(AddressesPage::class)
            ->call('edit', $address->id)
            ->assertNotFound();
    }

    public function test_guest_is_redirected_from_address_management(): void
    {
        $this->get(route('store.account.addresses'))->assertRedirect(route('login'));
    }
}
