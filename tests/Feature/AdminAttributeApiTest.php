<?php

namespace Tests\Feature;

use App\Models\Attribute as ProductAttribute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttributeApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::create(['name' => 'مدیر آزمایشی', 'phone' => '09120000009', 'password' => 'password']);
        $user->role = 'admin';
        $user->save();
        return $user;
    }

    public function test_admin_can_create_attribute_with_values(): void
    {
        $admin = $this->admin();
        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/attributes', [
            'name' => 'رنگ', 'slug' => 'color', 'display_type' => 'color',
            'is_filterable' => true, 'sort_order' => 1,
            'values' => [
                ['value' => 'مشکی', 'slug' => 'black', 'color_code' => '#000000'],
                ['value' => 'سفید', 'slug' => 'white', 'color_code' => '#FFFFFF'],
            ],
        ]);
        $response->assertCreated()->assertJsonPath('data.slug', 'color');
        $this->assertDatabaseHas('attribute_values', [
            'attribute_id' => $response->json('data.id'), 'slug' => 'black', 'color_code' => '#000000',
        ]);
    }

    public function test_admin_can_update_and_add_attribute_values_without_deleting_existing_values(): void
    {
        $admin = $this->admin();
        $attribute = ProductAttribute::create([
            'name' => 'حافظه', 'slug' => 'storage', 'display_type' => 'button', 'is_filterable' => true,
        ]);
        $value = $attribute->values()->create(['value' => '۱۲۸ گیگ', 'slug' => '128gb']);

        $this->actingAs($admin, 'sanctum')->putJson("/api/admin/attributes/{$attribute->id}", [
            'name' => 'ظرفیت حافظه', 'slug' => 'storage-capacity',
            'display_type' => 'button', 'is_filterable' => true,
            'values' => [
                ['id' => $value->id, 'value' => '۱۲۸ گیگابایت', 'slug' => '128gb'],
                ['value' => '۲۵۶ گیگابایت', 'slug' => '256gb'],
            ],
        ])->assertOk();

        $this->assertDatabaseHas('attribute_values', ['id' => $value->id, 'value' => '۱۲۸ گیگابایت']);
        $this->assertDatabaseHas('attribute_values', ['attribute_id' => $attribute->id, 'slug' => '256gb']);
    }

    public function test_customer_cannot_manage_attributes(): void
    {
        $customer = User::create(['name' => 'مشتری آزمایشی', 'phone' => '09120000010', 'password' => 'password']);
        $customer->role = 'customer';
        $customer->save();

        $this->actingAs($customer, 'sanctum')->getJson('/api/admin/attributes')->assertForbidden();
    }
}
