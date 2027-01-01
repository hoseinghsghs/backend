<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminCatalogController extends Controller
{
    public function store(Request $request)
    {
        $data = $this->validatedProductData($request);
        $product = DB::transaction(function () use ($data, $request) {
            $productData = collect($data)->except('variants')->all();
            // Keep legacy NOT NULL columns populated while old endpoints are phased out.
            $productData['price'] = collect($data['variants'])->min('price');
            $productData['stock'] = collect($data['variants'])->sum(fn ($variant) => $variant['initial_stock'] ?? 0);
            $product = Product::create($productData);
            $warehouse = $this->defaultWarehouse();

            foreach ($data['variants'] as $variantData) {
                $variant = $this->createVariant($product, $variantData);
                $stock = $variantData['initial_stock'] ?? 0;
                Inventory::create([
                    'warehouse_id' => $warehouse->id,
                    'product_variant_id' => $variant->id,
                    'quantity' => $stock,
                    'reserved_quantity' => 0,
                ]);

                if ($stock > 0) {
                    InventoryMovement::create([
                        'warehouse_id' => $warehouse->id,
                        'product_variant_id' => $variant->id,
                        'type' => 'initial',
                        'quantity' => $stock,
                        'created_by' => $request->user()->id,
                        'note' => 'موجودی اولیه هنگام ایجاد تنوع',
                    ]);
                }
            }

            return $product;
        });

        return response()->json(['message' => 'Product created successfully.', 'id' => $product->id], 201);
    }

    public function update(Request $request, int $id)
    {
        $data = $this->validatedProductData($request, $id);
        DB::transaction(function () use ($data, $id, $request) {
            $product = Product::query()->lockForUpdate()->findOrFail($id);
            $product->update(collect($data)->except('variants')->all());

            foreach ($data['variants'] as $variantData) {
                if (! empty($variantData['id'])) {
                    $variant = $product->variants()->lockForUpdate()->findOrFail($variantData['id']);
                    $variant->update(collect($variantData)->except(['id', 'initial_stock', 'attributes'])->all());
                } else {
                    $variant = $this->createVariant($product, $variantData);
                    $warehouse = $this->defaultWarehouse();
                    $initialStock = $variantData['initial_stock'] ?? 0;
                    Inventory::create([
                        'warehouse_id' => $warehouse->id,
                        'product_variant_id' => $variant->id,
                        'quantity' => $initialStock,
                        'reserved_quantity' => 0,
                    ]);

                    if ($initialStock > 0) {
                        InventoryMovement::create([
                            'warehouse_id' => $warehouse->id,
                            'product_variant_id' => $variant->id,
                            'type' => 'initial',
                            'quantity' => $initialStock,
                            'created_by' => $request->user()->id,
                            'note' => 'موجودی اولیه هنگام افزودن تنوع',
                        ]);
                    }
                }

                if (array_key_exists('attributes', $variantData)) {
                    $this->syncVariantAttributes($variant, $variantData['attributes']);
                }
            }

            // Keep legacy values in sync for any older integration still using them.
            $product->forceFill([
                'price' => $product->variants()->min('price'),
                'stock' => Inventory::query()
                    ->whereIn('product_variant_id', $product->variants()->select('id'))
                    ->sum('quantity'),
            ])->save();
        });

        return response()->json(['message' => 'Product updated successfully.']);
    }

    public function adjustInventory(Request $request, int $variantId)
    {
        $data = $request->validate([
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'direction' => ['required', 'in:increase,decrease'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($data, $variantId, $request) {
            $variant = ProductVariant::query()->lockForUpdate()->findOrFail($variantId);
            $warehouse = isset($data['warehouse_id'])
                ? Warehouse::query()->whereKey($data['warehouse_id'])->lockForUpdate()->firstOrFail()
                : $this->defaultWarehouse();
            $inventory = Inventory::query()
                ->where('warehouse_id', $warehouse->id)
                ->where('product_variant_id', $variant->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newQuantity = $data['direction'] === 'increase'
                ? $inventory->quantity + $data['quantity']
                : $inventory->quantity - $data['quantity'];

            if ($newQuantity < ($inventory->reserved_quantity + $inventory->quarantined_quantity)) {
                throw ValidationException::withMessages([
                    'quantity' => 'موجودی جدید نمی‌تواند از مجموع موجودی رزروشده و قرنطینه کمتر باشد.',
                ]);
            }

            $inventory->update(['quantity' => $newQuantity]);
            InventoryMovement::create([
                'warehouse_id' => $warehouse->id,
                'product_variant_id' => $variant->id,
                'type' => $data['direction'] === 'increase' ? 'adjustment_in' : 'adjustment_out',
                'quantity' => $data['quantity'],
                'created_by' => $request->user()->id,
                'note' => $data['note'] ?? null,
            ]);

            $product = $variant->product()->firstOrFail();
            $product->forceFill([
                'stock' => Inventory::query()
                    ->whereIn('product_variant_id', $product->variants()->select('id'))
                    ->sum('quantity'),
            ])->save();

            $product = $variant->product()->firstOrFail();
            $product->forceFill([
                'stock' => Inventory::query()
                    ->whereIn('product_variant_id', $product->variants()->select('id'))
                    ->sum('quantity'),
            ])->save();
        });

        return response()->json(['message' => 'Inventory adjusted successfully.']);
    }

    private function validatedProductData(Request $request, ?int $productId = null): array
    {
        $data = $request->all();

        $variantSkus = collect($data['variants'] ?? [])->pluck('sku')->filter();
        if ($variantSkus->count() !== $variantSkus->unique()->count()) {
            throw ValidationException::withMessages([
                'variants' => 'کد SKU هر تنوع باید یکتا باشد.',
            ]);
        }

        $variantBarcodes = collect($data['variants'] ?? [])->pluck('barcode')->filter();
        if ($variantBarcodes->count() !== $variantBarcodes->unique()->count()) {
            throw ValidationException::withMessages([
                'variants' => 'بارکد هر تنوع باید یکتا باشد.',
            ]);
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($productId)],
            'description' => ['nullable', 'string'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'is_active' => ['required', 'boolean'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['nullable', 'string', 'max:180'],
            'variants.*.price' => ['required', 'integer', 'min:1'],
            'variants.*.compare_at_price' => ['nullable', 'integer', 'min:1'],
            'variants.*.cost_price' => ['nullable', 'integer', 'min:0'],
            'variants.*.is_active' => ['required', 'boolean'],
            'variants.*.initial_stock' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'variants.*.attributes' => ['sometimes', 'array'],
            'variants.*.attributes.*' => ['integer', 'distinct', 'exists:attribute_values,id'],
        ];

        foreach (($data['variants'] ?? []) as $index => $variantData) {
            $variantId = $variantData['id'] ?? null;
            $rules["variants.$index.sku"] = [
                'required', 'string', 'max:100', 'distinct',
                Rule::unique('product_variants', 'sku')->ignore($variantId),
            ];
            $rules["variants.$index.barcode"] = [
                'nullable', 'string', 'max:100', 'distinct',
                Rule::unique('product_variants', 'barcode')->ignore($variantId),
            ];
        }

        $validated = $request->validate($rules);

        foreach ($validated['variants'] as $index => $variantData) {
            if (! empty($variantData['id']) && $productId) {
                $exists = ProductVariant::query()
                    ->where('product_id', $productId)
                    ->whereKey($variantData['id'])->exists();
                if (! $exists) {
                    throw ValidationException::withMessages([
                        "variants.$index.id" => 'این تنوع متعلق به محصول انتخاب‌شده نیست.',
                    ]);
                }
            }

            if (isset($variantData['attributes'])) {
                $attributeIds = DB::table('attribute_values')
                    ->whereIn('id', $variantData['attributes'])
                    ->pluck('attribute_id');
                if ($attributeIds->unique()->count() !== $attributeIds->count()) {
                    throw ValidationException::withMessages([
                        "variants.$index.attributes" => 'برای هر ویژگی فقط یک مقدار انتخاب کنید.',
                    ]);
                }
            }
        }

        return $validated;
    }

    private function createVariant(Product $product, array $data): ProductVariant
    {
        $variant = $product->variants()->create(
            collect($data)->except(['id', 'initial_stock', 'attributes'])->all()
        );
        if (isset($data['attributes'])) {
            $this->syncVariantAttributes($variant, $data['attributes']);
        }
        return $variant;
    }

    private function syncVariantAttributes(ProductVariant $variant, array $attributeValueIds): void
    {
        $pivot = DB::table('attribute_values')->whereIn('id', $attributeValueIds)
            ->get(['id', 'attribute_id'])
            ->mapWithKeys(fn ($value) => [$value->id => ['attribute_id' => $value->attribute_id]])
            ->all();
        $variant->attributeValues()->sync($pivot);
    }

    private function defaultWarehouse(): Warehouse
    {
        return Warehouse::query()->where('is_default', true)->where('is_active', true)
            ->lockForUpdate()->firstOrFail();
    }
}
