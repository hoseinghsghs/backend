<?php

namespace App\Livewire\Admin\Products;

use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Form extends Component
{
    #[Locked]
    public ?int $productId = null;

    public string $name = '';
    public string $slug = '';
    public string $shortDescription = '';
    public string $description = '';
    public ?int $categoryId = null;
    public ?int $brandId = null;
    public string $metaTitle = '';
    public string $metaDescription = '';
    public bool $isActive = true;

    public array $variants = [];

    public function mount(?Product $product = null): void
    {
        if ($product?->exists) {
            $this->productId = $product->id;
            $this->name = $product->name;
            $this->slug = $product->slug;
            $this->shortDescription = $product->short_description ?? '';
            $this->description = $product->description ?? '';
            $this->categoryId = $product->category_id;
            $this->brandId = $product->brand_id;
            $this->metaTitle = $product->meta_title ?? '';
            $this->metaDescription = $product->meta_description ?? '';
            $this->isActive = (bool) $product->is_active;

            $warehouseId = Warehouse::query()->where('is_default', true)->value('id');
            $product->load(['variants.inventories', 'variants.attributeValues']);

            foreach ($product->variants as $variant) {
                $attributes = [];
                foreach ($variant->attributeValues as $value) {
                    $attributes[$value->pivot->attribute_id] = $value->id;
                }

                $inventory = $variant->inventories->firstWhere('warehouse_id', $warehouseId);
                $this->variants[] = [
                    'id' => $variant->id,
                    'name' => $variant->name ?? '',
                    'sku' => $variant->sku,
                    'barcode' => $variant->barcode ?? '',
                    'price' => (string) $variant->price,
                    'compare_at_price' => $variant->compare_at_price === null ? '' : (string) $variant->compare_at_price,
                    'cost_price' => $variant->cost_price === null ? '' : (string) $variant->cost_price,
                    'is_active' => (bool) $variant->is_active,
                    'initial_stock' => '',
                    'current_stock' => (int) ($inventory?->quantity ?? 0),
                    'attributes' => $attributes,
                ];
            }
        } else {
            $this->addVariant();
        }
    }

    public function updatedName(): void
    {
        if ($this->productId === null || $this->slug === '') {
            $this->slug = Str::slug($this->name);
        }
    }

    public function addVariant(): void
    {
        $this->variants[] = [
            'id' => null,
            'name' => '',
            'sku' => '',
            'barcode' => '',
            'price' => '',
            'compare_at_price' => '',
            'cost_price' => '',
            'is_active' => true,
            'initial_stock' => '0',
            'current_stock' => 0,
            'attributes' => [],
        ];
    }

    public function removeVariant(int $index): void
    {
        if (! empty($this->variants[$index]['id'])) {
            $this->addError("variants.$index", 'تنوع ثبت‌شده حذف نمی‌شود؛ برای توقف فروش، آن را غیرفعال کنید.');
            return;
        }

        unset($this->variants[$index]);
        $this->variants = array_values($this->variants);
    }

    public function save(): mixed
    {
        foreach ($this->variants as $index => $variant) {
            foreach (['barcode', 'compare_at_price', 'cost_price', 'initial_stock'] as $field) {
                if (array_key_exists($field, $variant) && $variant[$field] === '') {
                    $this->variants[$index][$field] = null;
                }
            }

            foreach ($variant['attributes'] ?? [] as $attributeId => $valueId) {
                if ($valueId === '') {
                    $this->variants[$index]['attributes'][$attributeId] = null;
                }
            }
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'slug' => array_merge(['required', 'string', 'max:255'], [$this->productId ? Rule::unique('products', 'slug')->ignore($this->productId) : Rule::unique('products', 'slug')]),
            'shortDescription' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'categoryId' => ['nullable', 'integer', 'exists:categories,id'],
            'brandId' => ['nullable', 'integer', 'exists:brands,id'],
            'metaTitle' => ['nullable', 'string', 'max:180'],
            'metaDescription' => ['nullable', 'string', 'max:320'],
            'isActive' => ['boolean'],
            'variants' => ['required', 'array', 'min:1'],
        ];

        foreach ($this->variants as $index => $variant) {
            $rules["variants.$index.name"] = ['nullable', 'string', 'max:180'];
            $skuUnique = ! empty($variant['id'])
                ? Rule::unique('product_variants', 'sku')->ignore($variant['id'])
                : Rule::unique('product_variants', 'sku');
            $barcodeUnique = ! empty($variant['id'])
                ? Rule::unique('product_variants', 'barcode')->ignore($variant['id'])
                : Rule::unique('product_variants', 'barcode');

            $rules["variants.$index.sku"] = ['required', 'string', 'max:100', $skuUnique];
            $rules["variants.$index.barcode"] = ['nullable', 'string', 'max:100', $barcodeUnique];
            $rules["variants.$index.price"] = ['required', 'integer', 'min:1'];
            $rules["variants.$index.compare_at_price"] = ['nullable', 'integer', 'min:1'];
            $rules["variants.$index.cost_price"] = ['nullable', 'integer', 'min:0'];
            $rules["variants.$index.is_active"] = ['boolean'];
            if (empty($variant['id'])) {
                $rules["variants.$index.initial_stock"] = ['nullable', 'integer', 'min:0', 'max:1000000'];
            }
            $rules["variants.$index.attributes"] = ['nullable', 'array'];
            $rules["variants.$index.attributes.*"] = ['nullable', 'integer', 'exists:attribute_values,id'];
        }

        $this->validate($rules);

        $skus = collect($this->variants)->pluck('sku')->map(fn ($sku) => trim($sku));
        if ($skus->unique()->count() !== $skus->count()) {
            throw ValidationException::withMessages(['variants' => 'کد SKU تنوع‌ها نباید تکراری باشد.']);
        }

        foreach ($this->variants as $index => $variant) {
            if (! empty($variant['compare_at_price']) && (int) $variant['compare_at_price'] < (int) $variant['price']) {
                throw ValidationException::withMessages([
                    "variants.$index.compare_at_price" => 'قیمت قبل از تخفیف نباید کمتر از قیمت فروش باشد.',
                ]);
            }
            if (! empty($variant['id']) && ! ProductVariant::query()->where('product_id', $this->productId)->whereKey($variant['id'])->exists()) {
                throw ValidationException::withMessages([
                    "variants.$index.id" => 'تنوع انتخاب‌شده متعلق به این محصول نیست.',
                ]);
            }
            $selectedValues = collect($variant['attributes'] ?? [])->filter()->values();
            if ($selectedValues->unique()->count() !== $selectedValues->count()) {
                throw ValidationException::withMessages([
                    "variants.$index.attributes" => 'مقدار ویژگی تکراری انتخاب شده است.',
                ]);
            }
            foreach ($variant['attributes'] ?? [] as $attributeId => $valueId) {
                if ($valueId && ! DB::table('attribute_values')->where('id', $valueId)->where('attribute_id', $attributeId)->exists()) {
                    throw ValidationException::withMessages([
                        "variants.$index.attributes.$attributeId" => 'مقدار انتخاب‌شده متعلق به این ویژگی نیست.',
                    ]);
                }
            }
        }

        DB::transaction(function () {
            $product = $this->productId
                ? Product::query()->lockForUpdate()->findOrFail($this->productId)
                : new Product();

            $product->fill([
                'name' => trim($this->name),
                'slug' => trim($this->slug),
                'short_description' => $this->shortDescription ?: null,
                'description' => $this->description ?: null,
                'category_id' => $this->categoryId,
                'brand_id' => $this->brandId,
                'meta_title' => $this->metaTitle ?: null,
                'meta_description' => $this->metaDescription ?: null,
                'price' => collect($this->variants)->min(fn ($variant) => (int) $variant['price']),
                'stock' => $this->productId ? (int) $product->stock : collect($this->variants)->sum(fn ($variant) => (int) ($variant['initial_stock'] ?? 0)),
                'is_active' => $this->isActive,
            ]);
            $product->save();

            $warehouse = Warehouse::query()->where('is_default', true)->where('is_active', true)->lockForUpdate()->firstOrFail();

            foreach ($this->variants as $data) {
                if (! empty($data['id'])) {
                    $variant = $product->variants()->lockForUpdate()->findOrFail($data['id']);
                    $variant->update([
                        'name' => $data['name'] ?: null,
                        'sku' => trim($data['sku']),
                        'barcode' => $data['barcode'] ?: null,
                        'price' => (int) $data['price'],
                        'compare_at_price' => ! blank($data['compare_at_price'] ?? null) ? (int) $data['compare_at_price'] : null,
                        'cost_price' => ! blank($data['cost_price'] ?? null) ? (int) $data['cost_price'] : null,
                        'is_active' => (bool) $data['is_active'],
                    ]);
                } else {
                    $variant = $product->variants()->create([
                        'name' => $data['name'] ?: null,
                        'sku' => trim($data['sku']),
                        'barcode' => $data['barcode'] ?: null,
                        'price' => (int) $data['price'],
                        'compare_at_price' => $data['compare_at_price'] !== '' ? (int) $data['compare_at_price'] : null,
                        'cost_price' => $data['cost_price'] !== '' ? (int) $data['cost_price'] : null,
                        'is_active' => (bool) $data['is_active'],
                    ]);

                    $stock = (int) ($data['initial_stock'] ?: 0);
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
                            'created_by' => auth()->id(),
                            'note' => 'موجودی اولیه هنگام ایجاد تنوع از پنل مدیریت',
                        ]);
                    }
                }

                $pivot = [];
                foreach ($data['attributes'] ?? [] as $attributeId => $valueId) {
                    if ($valueId) {
                        $pivot[$valueId] = ['attribute_id' => $attributeId];
                    }
                }
                $variant->attributeValues()->sync($pivot);
            }

            $product->forceFill([
                'price' => $product->variants()->min('price'),
                'stock' => Inventory::query()->whereIn('product_variant_id', $product->variants()->select('id'))->sum('quantity'),
            ])->save();
        });

        session()->flash('success', $this->productId ? 'تغییرات محصول ذخیره شد.' : 'محصول جدید با موفقیت ثبت شد.');

        return $this->redirectRoute('admin.products.index');
    }

    public function render()
    {
        return view('livewire.admin.products.form', [
            'categories' => Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'attributesList' => Attribute::query()->with(['values' => fn ($query) => $query->orderBy('sort_order')->orderBy('value')])->orderBy('sort_order')->get(),
        ]);
    }
}
