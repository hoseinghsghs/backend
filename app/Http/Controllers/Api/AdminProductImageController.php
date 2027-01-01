<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminProductImageController extends Controller
{
    public function store(Request $request, int $productId): JsonResponse
    {
        $product = Product::query()->findOrFail($productId);
        $data = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'alt_text' => ['nullable', 'string', 'max:180'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'is_primary' => ['sometimes', 'boolean'],
        ]);

        $variantId = $data['variant_id'] ?? null;
        $this->ensureVariantBelongsToProduct($variantId, $product->id);

        $path = $request->file('image')->storePublicly("products/{$product->id}", 'public');
        if (! $path) {
            throw new \RuntimeException('ذخیره تصویر با خطا مواجه شد.');
        }

        try {
            $image = DB::transaction(function () use ($data, $product, $variantId, $path) {
                Product::query()->lockForUpdate()->findOrFail($product->id);
                $hasPrimary = ProductImage::query()
                    ->where('product_id', $product->id)
                    ->when(
                        $variantId === null,
                        fn ($query) => $query->whereNull('product_variant_id'),
                        fn ($query) => $query->where('product_variant_id', $variantId)
                    )->where('is_primary', true)->exists();
                $isPrimary = (bool) ($data['is_primary'] ?? false) || ! $hasPrimary;
                if ($isPrimary) {
                    $this->clearPrimaryImage($product->id, $variantId);
                }

                return ProductImage::create([
                    'product_id' => $product->id,
                    'product_variant_id' => $variantId,
                    'path' => $path,
                    'alt_text' => $data['alt_text'] ?? null,
                    'sort_order' => $data['sort_order'] ?? 0,
                    'is_primary' => $isPrimary,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return response()->json(['data' => $this->imagePayload($image)], 201);
    }

    public function update(Request $request, int $productId, int $imageId): JsonResponse
    {
        $product = Product::query()->findOrFail($productId);
        $image = ProductImage::query()
            ->where('product_id', $product->id)
            ->findOrFail($imageId);

        $data = $request->validate([
            'alt_text' => ['sometimes', 'nullable', 'string', 'max:180'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'is_primary' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($image, $data, $product) {
            Product::query()->lockForUpdate()->findOrFail($product->id);
            if (($data['is_primary'] ?? false) === true) {
                $this->clearPrimaryImage($product->id, $image->product_variant_id);
            }
            $image->update($data);
        });

        return response()->json(['data' => $this->imagePayload($image->fresh())]);
    }

    public function reorder(Request $request, int $productId): JsonResponse
    {
        $product = Product::query()->findOrFail($productId);
        $data = $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*.id' => ['required', 'integer', 'distinct'],
            'images.*.sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);

        $ids = collect($data['images'])->pluck('id');
        $ownedCount = ProductImage::query()
            ->where('product_id', $product->id)
            ->whereIn('id', $ids)
            ->count();

        if ($ownedCount !== $ids->count()) {
            throw ValidationException::withMessages([
                'images' => 'یک یا چند تصویر متعلق به این محصول نیست.',
            ]);
        }

        DB::transaction(function () use ($data, $product) {
            foreach ($data['images'] as $item) {
                ProductImage::query()
                    ->where('product_id', $product->id)
                    ->whereKey($item['id'])
                    ->update(['sort_order' => $item['sort_order']]);
            }
        });

        return response()->json(['message' => 'ترتیب تصاویر ذخیره شد.']);
    }

    public function destroy(int $productId, int $imageId): JsonResponse
    {
        $product = Product::query()->findOrFail($productId);
        $image = ProductImage::query()
            ->where('product_id', $product->id)
            ->findOrFail($imageId);

        $path = $image->path;
        DB::transaction(function () use ($image, $product) {
            Product::query()->lockForUpdate()->findOrFail($product->id);
            $wasPrimary = $image->is_primary;
            $variantId = $image->product_variant_id;
            $image->delete();

            if ($wasPrimary) {
                $nextImage = ProductImage::query()
                    ->where('product_id', $product->id)
                    ->when(
                        $variantId === null,
                        fn ($query) => $query->whereNull('product_variant_id'),
                        fn ($query) => $query->where('product_variant_id', $variantId)
                    )
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->first();

                $nextImage?->update(['is_primary' => true]);
            }
        });

        Storage::disk('public')->delete($path);

        return response()->json(['message' => 'تصویر حذف شد.']);
    }

    private function ensureVariantBelongsToProduct(?int $variantId, int $productId): void
    {
        if ($variantId === null) {
            return;
        }

        $belongs = ProductVariant::query()
            ->where('product_id', $productId)
            ->whereKey($variantId)
            ->exists();

        if (! $belongs) {
            throw ValidationException::withMessages([
                'variant_id' => 'تنوع انتخاب‌شده متعلق به این محصول نیست.',
            ]);
        }
    }

    private function clearPrimaryImage(int $productId, ?int $variantId): void
    {
        ProductImage::query()
            ->where('product_id', $productId)
            ->when(
                $variantId === null,
                fn ($query) => $query->whereNull('product_variant_id'),
                fn ($query) => $query->where('product_variant_id', $variantId)
            )
            ->update(['is_primary' => false]);
    }

    private function imagePayload(ProductImage $image): array
    {
        return [
            'id' => $image->id,
            'product_id' => $image->product_id,
            'variant_id' => $image->product_variant_id,
            'path' => $image->path,
            'url' => Storage::disk('public')->url($image->path),
            'alt_text' => $image->alt_text,
            'sort_order' => $image->sort_order,
            'is_primary' => (bool) $image->is_primary,
        ];
    }
}
