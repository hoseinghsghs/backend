<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductImageApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::create([
            'name' => 'مدیر تصاویر',
            'phone' => '09120000020',
            'password' => 'password',
        ]);
        $user->role = 'admin';
        $user->save();

        return $user;
    }

    private function productWithVariant(string $suffix = 'main'): array
    {
        $product = Product::create([
            'name' => 'گوشی تصویر آزمایشی',
            'slug' => $suffix === 'main' ? 'image-test-phone' : "image-test-phone-{$suffix}",
            'price' => 100000,
            'stock' => 0,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'مشکی',
            'sku' => $suffix === 'main' ? 'IMAGE-BLACK' : 'IMAGE-BLACK-'.$suffix,
            'price' => 100000,
            'is_active' => true,
        ]);

        return [$product, $variant];
    }

    public function test_admin_can_upload_product_image_and_mark_it_primary(): void
    {
        Storage::fake('public');
        [$product] = $this->productWithVariant();
        $admin = $this->admin();

        $response = $this->actingAs($admin, 'sanctum')->post(
            "/api/admin/products/{$product->id}/images",
            [
                'image' => UploadedFile::fake()->image('product.jpg', 800, 800),
                'alt_text' => 'تصویر اصلی محصول',
                'sort_order' => 1,
                'is_primary' => true,
            ]
        );

        $response->assertCreated()->assertJsonPath('data.is_primary', true);
        $path = $response->json('data.path');
        Storage::disk('public')->assertExists($path);
        $this->assertDatabaseHas('product_images', [
            'product_id' => $product->id,
            'path' => $path,
            'is_primary' => true,
        ]);
    }

    public function test_primary_image_is_unique_within_product_or_variant_gallery(): void
    {
        Storage::fake('public');
        [$product, $variant] = $this->productWithVariant();
        $admin = $this->admin();

        $this->actingAs($admin, 'sanctum')->post(
            "/api/admin/products/{$product->id}/images",
            ['image' => UploadedFile::fake()->image('first.jpg'), 'is_primary' => true]
        )->assertCreated();

        $secondProductImage = $this->actingAs($admin, 'sanctum')->post(
            "/api/admin/products/{$product->id}/images",
            ['image' => UploadedFile::fake()->image('second-product.jpg'), 'is_primary' => true]
        )->assertCreated();

        $this->actingAs($admin, 'sanctum')->post(
            "/api/admin/products/{$product->id}/images",
            [
                'image' => UploadedFile::fake()->image('variant.jpg'),
                'variant_id' => $variant->id,
                'is_primary' => true,
            ]
        )->assertCreated();

        $this->assertDatabaseCount('product_images', 3);
        $this->assertDatabaseHas('product_images', [
            'product_id' => $product->id,
            'product_variant_id' => null,
            'is_primary' => false,
        ]);
        $this->assertDatabaseHas('product_images', [
            'id' => $secondProductImage->json('data.id'),
            'is_primary' => true,
        ]);
        $this->assertDatabaseHas('product_images', [
            'product_id' => $product->id,
            'product_variant_id' => null,
            'is_primary' => true,
        ]);
        $this->assertDatabaseHas('product_images', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'is_primary' => true,
        ]);
    }

    public function test_admin_can_reorder_and_delete_product_images(): void
    {
        Storage::fake('public');
        [$product] = $this->productWithVariant();
        $admin = $this->admin();
        $firstPath = UploadedFile::fake()->image('one.jpg')->store('products/test', 'public');
        $secondPath = UploadedFile::fake()->image('two.jpg')->store('products/test', 'public');
        $first = ProductImage::create([
            'product_id' => $product->id, 'path' => $firstPath, 'sort_order' => 0, 'is_primary' => true,
        ]);
        $second = ProductImage::create([
            'product_id' => $product->id, 'path' => $secondPath, 'sort_order' => 1,
        ]);

        $this->actingAs($admin, 'sanctum')->putJson("/api/admin/products/{$product->id}/images/order", [
            'images' => [
                ['id' => $first->id, 'sort_order' => 2],
                ['id' => $second->id, 'sort_order' => 0],
            ],
        ])->assertOk();

        $this->assertDatabaseHas('product_images', ['id' => $first->id, 'sort_order' => 2]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/products/{$product->id}/images/{$first->id}")
            ->assertOk();

        $this->assertDatabaseMissing('product_images', ['id' => $first->id]);
        Storage::disk('public')->assertMissing($firstPath);
        $this->assertDatabaseHas('product_images', ['id' => $second->id, 'is_primary' => true]);
    }

    public function test_customer_cannot_upload_product_images(): void
    {
        Storage::fake('public');
        [$product] = $this->productWithVariant();
        $customer = User::create([
            'name' => 'مشتری',
            'phone' => '09120000021',
            'password' => 'password',
        ]);
        $customer->role = 'customer';
        $customer->save();

        $this->actingAs($customer, 'sanctum')->post(
            "/api/admin/products/{$product->id}/images",
            ['image' => UploadedFile::fake()->image('not-allowed.jpg')]
        )->assertForbidden();
    }

    public function test_image_cannot_be_attached_to_a_variant_of_another_product(): void
    {
        Storage::fake('public');
        [$product] = $this->productWithVariant();
        [, $foreignVariant] = $this->productWithVariant('foreign');
        $admin = $this->admin();

        $this->actingAs($admin, 'sanctum')->post(
            "/api/admin/products/{$product->id}/images",
            [
                'image' => UploadedFile::fake()->image('foreign.jpg'),
                'variant_id' => $foreignVariant->id,
            ]
        )->assertUnprocessable();
    }
}
