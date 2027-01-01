<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'is_active' => (bool) $this->is_active,

            'brand' => $this->whenLoaded('brand', fn () => $this->brand ? [
                'id' => $this->brand->id,
                'name' => $this->brand->name,
                'slug' => $this->brand->slug,
            ] : null),

            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null),

            'price' => [
                'min' => $this->min_price !== null ? (int) $this->min_price : null,
                'max' => $this->max_price !== null ? (int) $this->max_price : null,
                'currency' => 'TOMAN',
            ],

            'available_quantity' => $this->whenLoaded(
                'activeVariants',
                fn () => $this->activeVariants->sum(
                    fn ($variant) => $variant->available_quantity
                )
            ),

            'images' => $this->whenLoaded(
                'images',
                fn () => $this->images->map(fn ($image) => [
                    'id' => $image->id,
                    'path' => $image->path,
                    'url' => Storage::disk('public')->url($image->path),
                    'alt_text' => $image->alt_text,
                    'is_primary' => (bool) $image->is_primary,
                    'sort_order' => $image->sort_order,
                ])->values()
            ),

            'variants' => ProductVariantResource::collection(
                $this->whenLoaded('activeVariants')
            ),
        ];
    }
}
