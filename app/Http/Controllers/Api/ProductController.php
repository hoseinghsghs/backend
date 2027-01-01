<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'string', 'max:150'],
            'category_id' => ['sometimes', 'integer', 'min:1'],
            'brand_id' => ['sometimes', 'integer', 'min:1'],
            'in_stock' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'in:latest,price_asc,price_desc,name_asc'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $query = $this->catalogQuery()
            ->where('is_active', true)
            ->whereHas('activeVariants');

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
            $category = Category::query()
                ->where('is_active', true)
                ->with(['children' => fn ($children) => $children->where('is_active', true)])
                ->find($validated['category_id']);

            if ($category) {
                $categoryIds = [
                    $category->id,
                    ...$category->children->pluck('id')->all(),
                ];
                $query->whereIn('category_id', $categoryIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if (! empty($validated['brand_id'])) {
            $query->where('brand_id', $validated['brand_id']);
        }

        if (array_key_exists('in_stock', $validated)) {
            $availableVariants = fn (Builder $variants) => $variants->whereHas(
                'inventories',
                fn (Builder $inventory) => $inventory->whereColumn(
                    'quantity',
                    '>',
                    'reserved_quantity'
                )
            );

            if ($validated['in_stock']) {
                $query->whereHas('activeVariants', $availableVariants);
            } else {
                $query->whereDoesntHave('activeVariants', $availableVariants);
            }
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
        $product = $this->catalogQuery()
            ->where('is_active', true)
            ->whereHas('activeVariants')
            ->findOrFail($id);

        return new ProductResource($product);
    }

    /**
     * Compatibility endpoint for the original single-variant product form.
     * New admin screens will use dedicated variant-aware endpoints.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:products,slug'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'integer', 'min:1'],
            'stock' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $product = DB::transaction(function () use ($data) {
            $product = Product::create($data);

            $variant = ProductVariant::create([
                'product_id' => $product->id,
                'name' => 'مدل پیش‌فرض',
                'sku' => 'PRD-'.$product->id.'-DEFAULT',
                'price' => $data['price'],
                'is_active' => $data['is_active'],
            ]);

            $warehouse = Warehouse::query()
                ->where('is_default', true)
                ->lockForUpdate()
                ->firstOrFail();

            Inventory::create([
                'warehouse_id' => $warehouse->id,
                'product_variant_id' => $variant->id,
                'quantity' => $data['stock'],
                'reserved_quantity' => 0,
            ]);

            return $product;
        });

        return response()->json([
            'message' => 'Product created successfully.',
            'id' => $product->id,
        ], 201);
    }

    /**
     * Compatibility endpoint for products with exactly one active variant.
     */
    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', 'unique:products,slug,'.$id],
            'description' => ['sometimes', 'nullable', 'string'],
            'price' => ['sometimes', 'required', 'integer', 'min:1'],
            'stock' => ['sometimes', 'required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $id) {
            $product = Product::query()->lockForUpdate()->findOrFail($id);
            $variantCount = $product->activeVariants()->count();

            if ((array_key_exists('price', $data) || array_key_exists('stock', $data)) && $variantCount !== 1) {
                throw ValidationException::withMessages([
                    'price' => 'Price and stock must be edited through variant management when a product has multiple variants.',
                ]);
            }

            $productUpdates = collect($data)->except(['price', 'stock'])->all();
            if (array_key_exists('price', $data)) {
                $productUpdates['price'] = $data['price'];
            }
            if (array_key_exists('stock', $data)) {
                $productUpdates['stock'] = $data['stock'];
            }

            if ($productUpdates !== []) {
                $product->update($productUpdates);
            }

            if ($variantCount === 1 && (array_key_exists('price', $data) || array_key_exists('stock', $data))) {
                $variant = $product->activeVariants()->lockForUpdate()->firstOrFail();

                if (array_key_exists('price', $data)) {
                    $variant->update(['price' => $data['price']]);
                }

                if (array_key_exists('stock', $data)) {
                    $warehouse = Warehouse::query()
                        ->where('is_default', true)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $inventory = Inventory::query()
                        ->where('warehouse_id', $warehouse->id)
                        ->where('product_variant_id', $variant->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($data['stock'] < $inventory->reserved_quantity) {
                        throw ValidationException::withMessages([
                            'stock' => 'Stock cannot be lower than the quantity already reserved.',
                        ]);
                    }

                    $inventory->update(['quantity' => $data['stock']]);
                }
            }
        });

        return response()->json(['message' => 'Product updated successfully.']);
    }

    public function destroy(int $id)
    {
        $product = Product::query()->findOrFail($id);
        $product->delete();

        return response()->json([
            'message' => 'Product deleted successfully.',
        ]);
    }

    private function catalogQuery(): Builder
    {
        return Product::query()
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
