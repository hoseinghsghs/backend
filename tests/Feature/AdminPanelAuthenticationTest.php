<?php

namespace Tests\Feature;

use App\Livewire\Admin\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_sign_in_to_the_livewire_panel(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'Secret12345',
        ]);
        $admin->forceFill(['role' => 'admin'])->save();

        Livewire::test(Login::class)
            ->set('email', 'admin@example.com')
            ->set('password', 'Secret12345')
            ->call('login')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_customer_cannot_sign_in_to_the_admin_panel(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer@example.com',
            'password' => 'Secret12345',
        ]);
        $customer->forceFill(['role' => 'customer'])->save();

        Livewire::test(Login::class)
            ->set('email', 'customer@example.com')
            ->set('password', 'Secret12345')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_customer_is_forbidden_from_dashboard(): void
    {
        $customer = User::factory()->create();
        $customer->forceFill(['role' => 'customer'])->save();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}
