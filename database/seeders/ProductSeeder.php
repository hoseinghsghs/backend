<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $warehouse = Warehouse::query()->where('is_default', true)->firstOrFail();

        $category = Category::withTrashed()->firstOrNew(['slug' => 'digital']);
        $category->fill(['name' => 'کالای دیجیتال', 'is_active' => true]);
        if ($category->trashed()) $category->restore();
        $category->save();

        $brand = Brand::withTrashed()->firstOrNew(['slug' => 'sample-brand']);
        $brand->fill(['name' => 'برند نمونه', 'is_active' => true]);
        if ($brand->trashed()) $brand->restore();
        $brand->save();

        $samples = [
            ['name' => 'گوشی سامسونگ', 'slug' => 'sample-samsung-phone', 'sku' => 'DEMO-SAMSUNG-001', 'price' => 25000000, 'stock' => 12],
            ['name' => 'لپ‌تاپ لنوو', 'slug' => 'sample-lenovo-laptop', 'sku' => 'DEMO-LENOVO-001', 'price' => 45000000, 'stock' => 6],
            ['name' => 'هدفون بی‌سیم', 'slug' => 'sample-wireless-headphone', 'sku' => 'DEMO-HEADPHONE-001', 'price' => 2000000, 'stock' => 20],
        ];

        foreach ($samples as $sample) {
            DB::transaction(function () use ($sample, $warehouse, $category, $brand) {
                $product = Product::withTrashed()->firstOrNew(['slug' => $sample['slug']]);
                $product->fill([
                    'name' => $sample['name'],
                    'description' => 'محصول نمونه برای آزمایش فروشگاه؛ اطلاعات را از پنل مدیریت ویرایش کنید.',
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'price' => $sample['price'],
                    'stock' => $sample['stock'],
                    'is_active' => true,
                ]);
                if ($product->trashed()) $product->restore();
                $product->save();

                $variant = ProductVariant::withTrashed()->firstOrNew(['sku' => $sample['sku']]);
                $variant->fill([
                    'product_id' => $product->id,
                    'name' => 'مدل پیش‌فرض',
                    'price' => $sample['price'],
                    'is_active' => true,
                ]);
                if ($variant->trashed()) $variant->restore();
                $variant->save();

                $inventory = Inventory::firstOrCreate(
                    ['warehouse_id' => $warehouse->id, 'product_variant_id' => $variant->id],
                    ['quantity' => $sample['stock'], 'reserved_quantity' => 0, 'quarantined_quantity' => 0],
                );

                $product->forceFill([
                    'price' => $variant->price,
                    'stock' => (int) $inventory->quantity,
                ])->save();

                if ($inventory->wasRecentlyCreated && $sample['stock'] > 0) {
                    InventoryMovement::create([
                        'warehouse_id' => $warehouse->id,
                        'product_variant_id' => $variant->id,
                        'type' => 'initial',
                        'quantity' => $sample['stock'],
                        'note' => 'موجودی اولیه محصول نمونه',
                    ]);
                }
            });
        }
    }
}
