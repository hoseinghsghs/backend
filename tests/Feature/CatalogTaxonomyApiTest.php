<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTaxonomyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_endpoint_returns_active_root_categories_and_active_children(): void
    {
        $root = Category::create([
            'name' => 'موبایل',
            'slug' => 'mobile',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Category::create([
            'parent_id' => $root->id,
            'name' => 'گوشی هوشمند',
            'slug' => 'smartphones',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Category::create([
            'parent_id' => $root->id,
            'name' => 'زیرگروه غیرفعال',
            'slug' => 'disabled-child',
            'is_active' => false,
        ]);

        Category::create([
            'name' => 'دسته غیرفعال',
            'slug' => 'disabled-root',
            'is_active' => false,
        ]);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'mobile')
            ->assertJsonPath('data.0.children.0.slug', 'smartphones')
            ->assertJsonMissing(['slug' => 'disabled-child'])
            ->assertJsonMissing(['slug' => 'disabled-root']);
    }

    public function test_brands_endpoint_returns_only_active_brands(): void
    {
        Brand::create(['name' => 'سامسونگ', 'slug' => 'samsung', 'is_active' => true]);
        Brand::create(['name' => 'برند غیرفعال', 'slug' => 'inactive-brand', 'is_active' => false]);

        $this->getJson('/api/brands')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'samsung')
            ->assertJsonMissing(['slug' => 'inactive-brand']);
    }
}
