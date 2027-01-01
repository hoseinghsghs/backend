<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProductVariantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'price' => (int) $this->price,
            'compare_at_price' => $this->compare_at_price !== null
                ? (int) $this->compare_at_price
                : null,
            'is_active' => (bool) $this->is_active,
            'available_quantity' => $this->available_quantity,

            'attributes' => $this->whenLoaded(
                'attributeValues',
                fn () => $this->attributeValues->map(fn ($value) => [
                    'id' => $value->id,
                    'attribute_id' => $value->attribute_id,
                    'attribute' => $value->attribute?->name,
                    'value' => $value->value,
                    'slug' => $value->slug,
                    'color_code' => $value->color_code,
                ])->values()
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
        ];
    }
}
