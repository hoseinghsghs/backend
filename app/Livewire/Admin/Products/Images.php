<?php

namespace App\Livewire\Admin\Products;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
class Images extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $productId;

    public $image = null;
    public ?int $variantId = null;
    public string $altText = '';

    public function mount(int $productId): void
    {
        $this->productId = $productId;
        Product::query()->findOrFail($productId);
    }

    public function upload(): void
    {
        $this->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'variantId' => ['nullable', 'integer'],
            'altText' => ['nullable', 'string', 'max:180'],
        ]);

        if ($this->variantId && ! ProductVariant::query()
            ->where('product_id', $this->productId)->whereKey($this->variantId)->exists()) {
            throw ValidationException::withMessages([
                'variantId' => 'این تنوع متعلق به محصول انتخاب‌شده نیست.',
            ]);
        }

        $path = $this->image->storePublicly("products/{$this->productId}", 'public');
        if (! $path) {
            throw new \RuntimeException('ذخیره تصویر با خطا مواجه شد.');
        }

        try {
            DB::transaction(function () use ($path) {
                Product::query()->lockForUpdate()->findOrFail($this->productId);
                $query = ProductImage::query()->where('product_id', $this->productId);
                $this->variantId
                    ? $query->where('product_variant_id', $this->variantId)
                    : $query->whereNull('product_variant_id');

                $isPrimary = ! $query->exists();
                ProductImage::create([
                    'product_id' => $this->productId,
                    'product_variant_id' => $this->variantId,
                    'path' => $path,
                    'alt_text' => $this->altText ?: null,
                    'sort_order' => (int) ProductImage::query()
                        ->where('product_id', $this->productId)
                        ->when($this->variantId, fn ($q) => $q->where('product_variant_id', $this->variantId), fn ($q) => $q->whereNull('product_variant_id'))
                        ->max('sort_order') + 1,
                    'is_primary' => $isPrimary,
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        $this->reset(['image', 'altText']);
        session()->flash('image_success', 'تصویر با موفقیت اضافه شد.');
    }

    public function makePrimary(int $imageId): void
    {
        $image = ProductImage::query()->where('product_id', $this->productId)->findOrFail($imageId);
        DB::transaction(function () use ($image) {
            Product::query()->lockForUpdate()->findOrFail($this->productId);
            ProductImage::query()->where('product_id', $this->productId)
                ->where('product_variant_id', $image->product_variant_id)
                ->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });
    }

    public function move(int $imageId, string $direction): void
    {
        if (! in_array($direction, ['up', 'down'], true)) {
            return;
        }

        $image = ProductImage::query()->where('product_id', $this->productId)->findOrFail($imageId);
        $scope = ProductImage::query()->where('product_id', $this->productId)
            ->where('product_variant_id', $image->product_variant_id);
        $images = $scope->orderBy('sort_order')->orderBy('id')->get();
        $index = $images->search(fn ($item) => $item->id === $image->id);
        $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index === false || ! $images->has($targetIndex)) {
            return;
        }

        DB::transaction(function () use ($images, $index, $targetIndex) {
            $first = $images[$index];
            $second = $images[$targetIndex];
            $firstOrder = $first->sort_order;
            $first->update(['sort_order' => $second->sort_order]);
            $second->update(['sort_order' => $firstOrder]);
        });
    }

    public function delete(int $imageId): void
    {
        $image = ProductImage::query()->where('product_id', $this->productId)->findOrFail($imageId);
        $path = $image->path;

        DB::transaction(function () use ($image) {
            Product::query()->lockForUpdate()->findOrFail($this->productId);
            $wasPrimary = $image->is_primary;
            $variantId = $image->product_variant_id;
            $image->delete();

            if ($wasPrimary) {
                ProductImage::query()->where('product_id', $this->productId)
                    ->where('product_variant_id', $variantId)
                    ->orderBy('sort_order')->orderBy('id')->first()
                    ?->update(['is_primary' => true]);
            }
        });

        Storage::disk('public')->delete($path);
    }

    public function render()
    {
        $product = Product::query()->with([
            'variants:id,product_id,name,sku',
            'images' => fn ($query) => $query->whereNull('product_variant_id')->orderBy('sort_order')->orderBy('id'),
        ])->findOrFail($this->productId);

        $variantImages = ProductImage::query()->where('product_id', $this->productId)
            ->whereNotNull('product_variant_id')->with('productVariant:id,name,sku')
            ->orderBy('product_variant_id')->orderBy('sort_order')->get();

        return view('livewire.admin.products.images', compact('product', 'variantImages'));
    }
}
