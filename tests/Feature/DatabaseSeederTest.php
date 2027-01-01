<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_products_are_seeded_with_variants_and_inventory(): void
    {
        $this->seed();

        $this->assertSame(3, Product::query()->whereIn('slug', [
            'sample-samsung-phone',
            'sample-lenovo-laptop',
            'sample-wireless-headphone',
        ])->count());

        $this->assertSame(3, ProductVariant::query()->where('sku', 'like', 'DEMO-%')->count());
        $this->assertSame(3, Inventory::query()
            ->whereHas('productVariant', fn ($query) => $query->where('sku', 'like', 'DEMO-%'))
            ->count());
    }

    public function test_running_seeders_twice_does_not_duplicate_demo_products_or_reset_stock(): void
    {
        $this->seed();
        $inventory = Inventory::query()
            ->whereHas('productVariant', fn ($query) => $query->where('sku', 'DEMO-SAMSUNG-001'))
            ->firstOrFail();
        $inventory->update(['quantity' => 7]);

        $this->seed();

        $this->assertSame(1, Product::query()->where('slug', 'sample-samsung-phone')->count());
        $this->assertSame(1, ProductVariant::query()->where('sku', 'DEMO-SAMSUNG-001')->count());
        $this->assertSame(7, $inventory->fresh()->quantity);
        $this->assertSame(7, $inventory->fresh()->productVariant->product->stock);
    }
}
