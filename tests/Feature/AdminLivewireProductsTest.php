<?php

namespace Tests\Feature;

use App\Livewire\Admin\Products\Form;
use App\Livewire\Admin\Products\Index;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLivewireProductsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'admin'])->save();

        return $user;
    }

    public function test_admin_can_create_product_with_multiple_variants_and_initial_inventory(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(Form::class)
            ->set('name', 'گوشی آزمایشی')
            ->set('slug', 'test-phone')
            ->set('isActive', true)
            ->set('variants', [
                [
                    'id' => null, 'name' => 'مشکی', 'sku' => 'TEST-PHONE-BLK',
                    'barcode' => '', 'price' => '12000000', 'compare_at_price' => '',
                    'cost_price' => '', 'is_active' => true, 'initial_stock' => '7',
                    'current_stock' => 0, 'attributes' => [],
                ],
                [
                    'id' => null, 'name' => 'سفید', 'sku' => 'TEST-PHONE-WHT',
                    'barcode' => '', 'price' => '12500000', 'compare_at_price' => '',
                    'cost_price' => '', 'is_active' => true, 'initial_stock' => '3',
                    'current_stock' => 0, 'attributes' => [],
                ],
            ])
            ->call('save')
            ->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('slug', 'test-phone')->firstOrFail();
        $this->assertDatabaseHas('product_variants', ['product_id' => $product->id, 'sku' => 'TEST-PHONE-BLK']);
        $this->assertDatabaseHas('product_variants', ['product_id' => $product->id, 'sku' => 'TEST-PHONE-WHT']);
        $this->assertDatabaseHas('inventory', ['quantity' => 7]);
        $this->assertDatabaseHas('inventory', ['quantity' => 3]);
        $this->assertDatabaseHas('inventory_movements', ['type' => 'initial', 'quantity' => 7, 'created_by' => $admin->id]);
    }

    public function test_customer_cannot_open_admin_product_screens(): void
    {
        $customer = User::factory()->create();
        $customer->forceFill(['role' => 'customer'])->save();

        $this->actingAs($customer)
            ->get(route('admin.products.index'))
            ->assertForbidden();
    }

    public function test_admin_can_search_products_and_soft_delete_from_list(): void
    {
        $admin = $this->admin();
        $product = Product::create([
            'name' => 'محصول قابل جست‌وجو',
            'slug' => 'searchable-product',
            'price' => 99000,
            'stock' => 0,
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)->test(Index::class)
            ->set('search', 'قابل جست‌وجو')
            ->assertSee('محصول قابل جست‌وجو')
            ->call('delete', $product->id);

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_existing_variant_stock_is_not_overwritten_when_editing_product(): void
    {
        $admin = $this->admin();
        $product = Product::create([
            'name' => 'محصول موجود',
            'slug' => 'existing-product',
            'price' => 300000,
            'stock' => 9,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'مدل اصلی',
            'sku' => 'EXISTING-001',
            'price' => 300000,
            'is_active' => true,
        ]);
        $warehouse = \App\Models\Warehouse::query()->where('code', 'MAIN')->firstOrFail();
        \App\Models\Inventory::create([
            'warehouse_id' => $warehouse->id,
            'product_variant_id' => $variant->id,
            'quantity' => 9,
            'reserved_quantity' => 2,
        ]);

        Livewire::actingAs($admin)->test(Form::class, ['product' => $product])
            ->set('name', 'محصول موجود ویرایش‌شده')
            ->set('variants.0.price', '320000')
            ->call('save')
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('inventory', [
            'product_variant_id' => $variant->id,
            'quantity' => 9,
            'reserved_quantity' => 2,
        ]);
    }
}
