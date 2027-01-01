<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogApiTest extends TestCase
{
    use RefreshDatabase;

    private function mainWarehouse(): Warehouse
    {
        return Warehouse::query()->where('code', 'MAIN')->firstOrFail();
    }

    public function test_product_list_uses_variant_price_and_inventory(): void
    {
        $product = Product::create([
            'name' => 'گوشی آزمایشی',
            'slug' => 'test-phone',
            'description' => 'توضیحات',
            'is_active' => true,
            'price' => 999999, // Legacy value must not be used by the catalog API.
            'stock' => 999,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'مشکی',
            'sku' => 'PHONE-BLACK',
            'price' => 12500000,
            'compare_at_price' => 14000000,
            'is_active' => true,
        ]);

        Inventory::create([
            'warehouse_id' => $this->mainWarehouse()->id,
            'product_variant_id' => $variant->id,
            'quantity' => 8,
            'reserved_quantity' => 3,
        ]);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('data.0.price.min', 12500000)
            ->assertJsonPath('data.0.price.max', 12500000)
            ->assertJsonPath('data.0.available_quantity', 5)
            ->assertJsonPath('data.0.variants.0.price', 12500000)
            ->assertJsonPath('data.0.variants.0.available_quantity', 5)
            ->assertJsonMissingPath('data.0.stock');
    }

    public function test_parent_category_filter_includes_active_child_categories(): void
    {
        $parent = Category::create([
            'name' => 'الکترونیک',
            'slug' => 'electronics',
            'is_active' => true,
        ]);
        $child = Category::create([
            'parent_id' => $parent->id,
            'name' => 'موبایل',
            'slug' => 'mobile',
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $child->id,
            'name' => 'گوشی فرزند دسته',
            'slug' => 'child-category-phone',
            'price' => 1000,
            'stock' => 1,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'مدل اصلی',
            'sku' => 'CHILD-CATEGORY-PHONE',
            'price' => 1000,
            'is_active' => true,
        ]);
        Inventory::create([
            'warehouse_id' => $this->mainWarehouse()->id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
            'reserved_quantity' => 0,
        ]);

        $this->getJson('/api/products?category_id='.$parent->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'child-category-phone');
    }

    public function test_product_list_can_filter_products_by_available_inventory(): void
    {
        foreach ([
            ['available-phone', 'گوشی موجود', 10, 2],
            ['unavailable-phone', 'گوشی ناموجود', 5, 5],
        ] as [$slug, $name, $quantity, $reserved]) {
            $product = Product::create([
                'name' => $name,
                'slug' => $slug,
                'price' => 1000,
                'stock' => 0,
                'is_active' => true,
            ]);

            $variant = ProductVariant::create([
                'product_id' => $product->id,
                'name' => 'مدل اصلی',
                'sku' => strtoupper($slug),
                'price' => 1000,
                'is_active' => true,
            ]);

            Inventory::create([
                'warehouse_id' => $this->mainWarehouse()->id,
                'product_variant_id' => $variant->id,
                'quantity' => $quantity,
                'reserved_quantity' => $reserved,
            ]);
        }

        $this->getJson('/api/products?in_stock=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'available-phone');

        $this->getJson('/api/products?in_stock=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'unavailable-phone');
    }

    public function test_product_details_returns_404_for_inactive_product(): void
    {
        $product = Product::create([
            'name' => 'محصول غیرفعال',
            'slug' => 'inactive-product',
            'price' => 1000,
            'stock' => 0,
            'is_active' => false,
        ]);

        $this->getJson("/api/products/{$product->id}")->assertNotFound();
    }

    public function test_product_list_can_filter_by_search_and_sort_by_price(): void
    {
        foreach ([['cheap-phone', 'گوشی ارزان', 5000000], ['costly-phone', 'گوشی گران', 15000000]] as [$slug, $name, $price]) {
            $product = Product::create([
                'name' => $name,
                'slug' => $slug,
                'price' => $price,
                'stock' => 2,
                'is_active' => true,
            ]);

            $variant = ProductVariant::create([
                'product_id' => $product->id,
                'name' => 'مدل اصلی',
                'sku' => strtoupper($slug),
                'price' => $price,
                'is_active' => true,
            ]);

            Inventory::create([
                'warehouse_id' => $this->mainWarehouse()->id,
                'product_variant_id' => $variant->id,
                'quantity' => 2,
                'reserved_quantity' => 0,
            ]);
        }

        $this->getJson('/api/products?search=گوشی&sort=price_asc')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'cheap-phone')
            ->assertJsonPath('data.1.slug', 'costly-phone');
    }
}
