<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTaxonomyApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::create([
            'name' => 'مدیر دسته‌بندی',
            'phone' => '09120000030',
            'password' => 'password',
        ]);
        $user->role = 'admin';
        $user->save();

        return $user;
    }

    public function test_admin_can_create_update_and_delete_category(): void
    {
        $admin = $this->admin();
        $parent = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/categories', [
            'name' => 'کالای دیجیتال',
            'slug' => 'digital',
            'is_active' => true,
        ])->assertCreated()->json('data');

        $child = $this->postJson('/api/admin/categories', [
            'parent_id' => $parent['id'],
            'name' => 'موبایل',
            'slug' => 'mobile',
            'is_active' => true,
        ])->assertCreated()->json('data');

        $this->putJson("/api/admin/categories/{$child['id']}", [
            'parent_id' => $parent['id'],
            'name' => 'گوشی موبایل',
            'slug' => 'mobile-phones',
            'is_active' => false,
        ])->assertOk()->assertJsonPath('data.name', 'گوشی موبایل');

        $this->deleteJson("/api/admin/categories/{$parent['id']}")
            ->assertUnprocessable();

        $this->deleteJson("/api/admin/categories/{$child['id']}")->assertOk();
        $this->deleteJson("/api/admin/categories/{$parent['id']}")->assertOk();
        $this->assertSoftDeleted('categories', ['id' => $parent['id']]);
    }

    public function test_admin_can_manage_brands_and_customer_api_hides_inactive_brand(): void
    {
        $admin = $this->admin();
        $brand = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/brands', [
            'name' => 'سامسونگ',
            'slug' => 'samsung',
            'is_active' => true,
        ])->assertCreated()->json('data');

        $this->putJson("/api/admin/brands/{$brand['id']}", [
            'name' => 'سامسونگ الکترونیکس',
            'slug' => 'samsung-electronics',
            'is_active' => false,
        ])->assertOk();

        $this->getJson('/api/brands')->assertOk()->assertJsonCount(0, 'data');
        $this->deleteJson("/api/admin/brands/{$brand['id']}")->assertOk();
        $this->assertSoftDeleted('brands', ['id' => $brand['id']]);
    }

    public function test_customer_cannot_manage_categories_or_brands(): void
    {
        $customer = User::create([
            'name' => 'مشتری',
            'phone' => '09120000031',
            'password' => 'password',
        ]);
        $customer->role = 'customer';
        $customer->save();

        $this->actingAs($customer, 'sanctum')->postJson('/api/admin/categories', [])->assertForbidden();
        $this->actingAs($customer, 'sanctum')->postJson('/api/admin/brands', [])->assertForbidden();
    }

    public function test_category_parent_must_be_a_root_category(): void
    {
        $admin = $this->admin();
        $root = Category::create(['name' => 'ریشه', 'slug' => 'root', 'is_active' => true]);
        $child = Category::create(['parent_id' => $root->id, 'name' => 'فرزند', 'slug' => 'child', 'is_active' => true]);

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/categories', [
            'parent_id' => $child->id,
            'name' => 'سطح سوم',
            'slug' => 'third-level',
            'is_active' => true,
        ])->assertUnprocessable();
    }
}
