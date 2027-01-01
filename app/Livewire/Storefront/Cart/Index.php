<?php

namespace App\Livewire\Storefront\Cart;

use App\Models\ProductVariant;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.storefront')]
class Index extends Component
{
    public function updateQuantity(int $variantId, int $quantity): void
    {
        $cart = session('store_cart', []);
        $key = (string) $variantId;
        if (! isset($cart[$key])) return;

        if ($quantity < 1) {
            unset($cart[$key]);
            session()->put('store_cart', $cart);
            return;
        }

        $variant = ProductVariant::query()->where('is_active', true)->with('inventories')->find($variantId);
        if (! $variant) {
            unset($cart[$key]);
        } else {
            $available = (int) $variant->inventories->sum(
                fn ($inventory) => $inventory->quantity - $inventory->reserved_quantity - ($inventory->quarantined_quantity ?? 0)
            );
            $cart[$key] = min($quantity, max(0, $available));
            if ($cart[$key] < 1) unset($cart[$key]);
        }

        session()->put('store_cart', $cart);
    }

    public function remove(int $variantId): void
    {
        $cart = session('store_cart', []);
        unset($cart[(string) $variantId]);
        session()->put('store_cart', $cart);
    }

    public function render()
    {
        $cart = session('store_cart', []);
        $variants = ProductVariant::query()->whereIn('id', array_keys($cart))
            ->where('is_active', true)->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->with(['product.images' => fn ($images) => $images->whereNull('product_variant_id')->orderByDesc('is_primary')->orderBy('sort_order'),
                'images', 'inventories'])->get()->keyBy('id');

        $items = [];
        $total = 0;
        foreach ($cart as $variantId => $quantity) {
            $variant = $variants->get((int) $variantId);
            if (! $variant) continue;
            $available = (int) $variant->inventories->sum(
                fn ($inventory) => $inventory->quantity - $inventory->reserved_quantity - ($inventory->quarantined_quantity ?? 0)
            );
            $quantity = min((int) $quantity, max(0, $available));
            if ($quantity < 1) continue;
            $lineTotal = $variant->price * $quantity;
            $total += $lineTotal;
            $image = $variant->images->first() ?? $variant->product->images->first();
            $items[] = ['variant' => $variant, 'quantity' => $quantity, 'line_total' => $lineTotal,
                'image_url' => $image ? \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) : null];
        }

        return view('livewire.storefront.cart.index', compact('items', 'total'));
    }
}
