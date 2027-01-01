<?php

namespace Tests\Feature;

use App\Livewire\Storefront\Cart\Index as CartIndex;
use App\Livewire\Storefront\Products\Show as ProductShow;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    private function makeProduct(int $quantity = 5): array
    {
        $category = Category::create(['name' => 'دیجیتال', 'slug' => 'digital', 'is_active' => true]);
        $product = Product::create(['name' => 'گوشی آزمایشی', 'slug' => 'test-phone',
            'short_description' => 'توضیح کوتاه', 'price' => 1000000, 'stock' => $quantity, 'is_active' => true,
            'category_id' => $category->id]);
        $variant = ProductVariant::create(['product_id' => $product->id, 'name' => '۱۲۸ گیگابایت',
            'sku' => 'PHONE-128', 'price' => 1000000, 'is_active' => true]);
        $warehouse = Warehouse::query()->where('code', 'MAIN')->firstOrFail();
        Inventory::create(['warehouse_id' => $warehouse->id, 'product_variant_id' => $variant->id,
            'quantity' => $quantity, 'reserved_quantity' => 0, 'quarantined_quantity' => 0]);

        return [$product, $variant];
    }

    public function test_storefront_home_and_product_listing_are_public(): void
    {
        $this->makeProduct();
        $this->get('/')->assertOk()->assertSee('انتخابی هوشمندانه');
        $this->get('/products')->assertOk()->assertSee('گوشی آزمایشی');
    }

    public function test_product_detail_displays_variant_and_adds_it_to_cart(): void
    {
        [$product, $variant] = $this->makeProduct();
        Livewire::test(ProductShow::class, ['slug' => $product->slug])
            ->assertSee('گوشی آزمایشی')
            ->assertSee('۱۲۸ گیگابایت')
            ->call('addToCart')
            ->assertHasNoErrors();

        $this->assertSame([(string) $variant->id => 1], session('store_cart'));
    }

    public function test_cart_does_not_allow_quantity_above_sellable_stock(): void
    {
        [$product, $variant] = $this->makeProduct(2);
        session()->put('store_cart', [(string) $variant->id => 1]);

        Livewire::test(CartIndex::class)
            ->call('updateQuantity', $variant->id, 9);

        $this->assertSame([(string) $variant->id => 2], session('store_cart'));
    }

    public function test_quarantined_stock_is_not_added_to_cart(): void
    {
        [$product, $variant] = $this->makeProduct(3);
        $variant->inventories()->update(['quarantined_quantity' => 3]);

        Livewire::test(ProductShow::class, ['slug' => $product->slug])
            ->call('addToCart')
            ->assertHasErrors('cart');

        $this->assertSame([], session('store_cart', []));
    }
}
