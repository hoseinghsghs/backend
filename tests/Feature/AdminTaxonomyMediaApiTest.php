<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTaxonomyMediaApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::create([
            'name' => 'مدیر رسانه دسته‌بندی',
            'phone' => '09120000040',
            'password' => 'password',
        ]);
        $user->role = 'admin';
        $user->save();

        return $user;
    }

    public function test_admin_can_upload_replace_and_delete_category_image(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'دیجیتال', 'slug' => 'digital-media', 'is_active' => true]);
        $admin = $this->admin();

        $first = $this->actingAs($admin, 'sanctum')->post(
            "/api/admin/categories/{$category->id}/image",
            ['image' => UploadedFile::fake()->image('first.png')]
        )->assertOk();
        $firstPath = $first->json('data.image_path');
        Storage::disk('public')->assertExists($firstPath);

        $second = $this->post(
            "/api/admin/categories/{$category->id}/image",
            ['image' => UploadedFile::fake()->image('second.webp')]
        )->assertOk();
        $secondPath = $second->json('data.image_path');
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        $this->deleteJson("/api/admin/categories/{$category->id}/image")->assertOk();
        Storage::disk('public')->assertMissing($secondPath);
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'image_path' => null]);
    }

    public function test_admin_can_upload_and_delete_brand_logo(): void
    {
        Storage::fake('public');
        $brand = Brand::create(['name' => 'نمونه', 'slug' => 'sample-media', 'is_active' => true]);
        $admin = $this->admin();

        $response = $this->actingAs($admin, 'sanctum')->post(
            "/api/admin/brands/{$brand->id}/logo",
            ['logo' => UploadedFile::fake()->image('logo.jpg')]
        )->assertOk();
        $path = $response->json('data.logo_path');
        Storage::disk('public')->assertExists($path);

        $this->deleteJson("/api/admin/brands/{$brand->id}/logo")->assertOk();
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseHas('brands', ['id' => $brand->id, 'logo_path' => null]);
    }

    public function test_customer_cannot_upload_taxonomy_media(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'دیجیتال', 'slug' => 'digital-customer', 'is_active' => true]);
        $customer = User::create(['name' => 'مشتری', 'phone' => '09120000041', 'password' => 'password']);
        $customer->role = 'customer';
        $customer->save();

        $this->actingAs($customer, 'sanctum')->post(
            "/api/admin/categories/{$category->id}/image",
            ['image' => UploadedFile::fake()->image('no.png')]
        )->assertForbidden();
    }

    public function test_taxonomy_media_rejects_non_image_files(): void
    {
        Storage::fake('public');
        $brand = Brand::create(['name' => 'نمونه', 'slug' => 'sample-invalid-media', 'is_active' => true]);

        $this->actingAs($this->admin(), 'sanctum')->post(
            "/api/admin/brands/{$brand->id}/logo",
            ['logo' => UploadedFile::fake()->create('payload.txt', 10, 'text/plain')]
        )->assertUnprocessable();
    }
}
