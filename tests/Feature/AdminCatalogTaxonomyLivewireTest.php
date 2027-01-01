<?php

namespace Tests\Feature;

use App\Livewire\Admin\Catalog\Attributes as AttributesPage;
use App\Livewire\Admin\Catalog\Taxonomy as TaxonomyPage;
use App\Models\Attribute as ProductAttribute;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCatalogTaxonomyLivewireTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'admin'])->save();

        return $user;
    }

    public function test_admin_can_create_parent_and_child_categories(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(TaxonomyPage::class)
            ->set('tab', 'categories')
            ->set('categoryName', 'موبایل')
            ->set('categorySlug', 'mobile')
            ->call('saveCategory')
            ->assertHasNoErrors();

        $parent = Category::query()->where('slug', 'mobile')->firstOrFail();

        Livewire::actingAs($admin)->test(TaxonomyPage::class)
            ->set('categoryName', 'گوشی هوشمند')
            ->set('categorySlug', 'smartphones')
            ->set('categoryParentId', $parent->id)
            ->call('saveCategory')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'slug' => 'smartphones',
            'parent_id' => $parent->id,
        ]);
    }

    public function test_admin_can_upload_brand_logo(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(TaxonomyPage::class)
            ->set('tab', 'brands')
            ->set('brandName', 'برند آزمایشی')
            ->set('brandSlug', 'test-brand')
            ->set('brandLogo', UploadedFile::fake()->image('logo.png'))
            ->call('saveBrand')
            ->assertHasNoErrors();

        $brand = \App\Models\Brand::query()->where('slug', 'test-brand')->firstOrFail();
        $this->assertNotNull($brand->logo_path);
        Storage::disk('public')->assertExists($brand->logo_path);
    }

    public function test_admin_can_create_attribute_with_values(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(AttributesPage::class)
            ->set('name', 'رنگ')
            ->set('slug', 'color')
            ->set('displayType', 'color')
            ->call('addValue')
            ->set('values.0.value', 'مشکی')
            ->set('values.0.slug', 'black')
            ->set('values.0.color_code', '#000000')
            ->call('addValue')
            ->set('values.1.value', 'سفید')
            ->set('values.1.slug', 'white')
            ->set('values.1.color_code', '#FFFFFF')
            ->call('save')
            ->assertHasNoErrors();

        $attribute = ProductAttribute::query()->where('slug', 'color')->firstOrFail();
        $this->assertDatabaseHas('attribute_values', [
            'attribute_id' => $attribute->id,
            'slug' => 'black',
            'color_code' => '#000000',
        ]);
        $this->assertDatabaseHas('attribute_values', [
            'attribute_id' => $attribute->id,
            'slug' => 'white',
        ]);
    }

    public function test_attribute_value_in_use_cannot_be_removed(): void
    {
        $admin = $this->admin();
        $attribute = ProductAttribute::create([
            'name' => 'حافظه',
            'slug' => 'memory',
            'display_type' => 'button',
            'is_filterable' => true,
        ]);
        $value = AttributeValue::create([
            'attribute_id' => $attribute->id,
            'value' => '۱۲۸ گیگابایت',
            'slug' => '128gb',
        ]);
        $product = Product::create([
            'name' => 'گوشی حافظه‌دار',
            'slug' => 'memory-phone',
            'price' => 100000,
            'stock' => 1,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => 'مدل ۱۲۸',
            'sku' => 'MEMORY-128',
            'price' => 100000,
            'is_active' => true,
        ]);
        $variant->attributeValues()->attach($value->id, ['attribute_id' => $attribute->id]);

        Livewire::actingAs($admin)->test(AttributesPage::class)
            ->call('edit', $attribute->id)
            ->call('removeValue', 0)
            ->assertHasErrors('values.0.value');

        $this->assertDatabaseHas('attribute_values', ['id' => $value->id]);
    }

    public function test_customer_cannot_open_catalog_management_pages(): void
    {
        $customer = User::factory()->create();
        $customer->forceFill(['role' => 'customer'])->save();

        $this->actingAs($customer)->get(route('admin.taxonomy.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.attributes.index'))->assertForbidden();
    }

    public function test_category_with_products_cannot_be_deleted_from_admin(): void
    {
        $admin = $this->admin();
        $category = Category::create(['name' => 'دسته', 'slug' => 'category-has-products', 'is_active' => true]);
        Product::create([
            'name' => 'محصول دسته',
            'slug' => 'category-product',
            'category_id' => $category->id,
            'price' => 100000,
            'stock' => 0,
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)->test(TaxonomyPage::class)
            ->call('deleteCategory', $category->id)
            ->assertHasErrors('categoryDelete');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'deleted_at' => null]);
    }
}
