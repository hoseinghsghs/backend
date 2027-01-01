<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'string', 'max:150'],
            'category_id' => ['sometimes', 'integer', 'min:1'],
            'brand_id' => ['sometimes', 'integer', 'min:1'],
            'sort' => ['sometimes', 'in:latest,price_asc,price_desc,name_asc'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Product::query()
            ->where('is_active', true)
            ->whereHas('activeVariants')
            ->with([
                'brand:id,name,slug',
                'category:id,name,slug',
                'images' => fn ($images) => $images
                    ->whereNull('product_variant_id')
                    ->orderBy('sort_order'),
                'activeVariants' => fn ($variants) => $variants
                    ->with([
                        'inventories:id,product_variant_id,warehouse_id,quantity,reserved_quantity',
                        'images' => fn ($images) => $images->orderBy('sort_order'),
                        'attributeValues.attribute:id,name,slug',
                    ])
                    ->orderBy('id'),
            ])
            ->withMin('activeVariants as min_price', 'price')
            ->withMax('activeVariants as max_price', 'price');

        if (! empty($validated['search'])) {
            $search = $this->normalizeSearch($validated['search']);
            $query->where(function (Builder $builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('activeVariants', fn (Builder $variants) =>
                        $variants->where('sku', 'like', "%{$search}%")
                    );
            });
        }

        if (! empty($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        if (! empty($validated['brand_id'])) {
            $query->where('brand_id', $validated['brand_id']);
        }

        match ($validated['sort'] ?? 'latest') {
            'price_asc' => $query->orderBy('min_price'),
            'price_desc' => $query->orderByDesc('min_price'),
            'name_asc' => $query->orderBy('name'),
            default => $query->latest(),
        };

        return ProductResource::collection(
            $query->paginate($validated['per_page'] ?? 12)->withQueryString()
        );
    }

    public function show(int $id): ProductResource
    {
        $product = Product::query()
            ->where('is_active', true)
            ->whereHas('activeVariants')
            ->with([
                'brand:id,name,slug',
                'category:id,name,slug',
                'images' => fn ($images) => $images
                    ->whereNull('product_variant_id')
                    ->orderBy('sort_order'),
                'activeVariants' => fn ($variants) => $variants
                    ->with([
                        'inventories:id,product_variant_id,warehouse_id,quantity,reserved_quantity',
                        'images' => fn ($images) => $images->orderBy('sort_order'),
                        'attributeValues.attribute:id,name,slug',
                    ])
                    ->orderBy('id'),
            ])
            ->withMin('activeVariants as min_price', 'price')
            ->withMax('activeVariants as max_price', 'price')
            ->findOrFail($id);

        return new ProductResource($product);
    }

    private function normalizeSearch(string $value): string
    {
        return strtr(trim($value), [
            'ي' => 'ی',
            'ك' => 'ک',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
    }
}
