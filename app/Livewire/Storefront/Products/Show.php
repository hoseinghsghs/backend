<?php

namespace App\Livewire\Storefront\Products;

use App\Models\Product;
use App\Models\ProductVariant;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.storefront')]
class Show extends Component
{
    public Product $product;
    public int $selectedVariantId = 0;
    public int $quantity = 1;
    public string $notice = '';

    public function mount(string $slug): void
    {
        $this->product = $this->findProduct($slug);
        $this->selectedVariantId = (int) ($this->product->activeVariants->first()?->id ?? 0);
    }

    public function updatedSelectedVariantId(): void
    {
        $this->quantity = 1;
        $this->notice = '';
    }

    public function addToCart(): void
    {
        $variant = ProductVariant::query()->where('product_id', $this->product->id)
            ->where('is_active', true)->with('inventories')->findOrFail($this->selectedVariantId);
        $available = (int) $variant->inventories->sum(
            fn ($inventory) => $inventory->quantity - $inventory->reserved_quantity - ($inventory->quarantined_quantity ?? 0)
        );

        if ($available < 1) {
            $this->addError('cart', 'این تنوع در حال حاضر موجود نیست.');
            return;
        }

        $cart = session('store_cart', []);
        $key = (string) $variant->id;
        $nextQuantity = (int) ($cart[$key] ?? 0) + max(1, $this->quantity);

        if ($nextQuantity > $available) {
            $this->addError('cart', 'تعداد انتخاب‌شده بیشتر از موجودی قابل فروش است.');
            return;
        }

        $cart[$key] = $nextQuantity;
        session()->put('store_cart', $cart);
        $this->resetErrorBag('cart');
        $this->notice = 'محصول به سبد خرید اضافه شد.';
    }

    private function findProduct(string $slug): Product
    {
        return Product::query()->where('slug', $slug)->where('is_active', true)
            ->whereHas('activeVariants')
            ->with([
                'category:id,name,slug',
                'brand:id,name,slug',
                'images' => fn ($images) => $images->whereNull('product_variant_id')->orderByDesc('is_primary')->orderBy('sort_order'),
                'activeVariants' => fn ($variants) => $variants->with([
                    'inventories', 'attributeValues.attribute',
                    'images' => fn ($images) => $images->orderBy('sort_order'),
                ])->orderBy('id'),
            ])->firstOrFail();
    }

    public function render()
    {
        return view('livewire.storefront.products.show', [
            'selectedVariant' => $this->product->activeVariants->firstWhere('id', $this->selectedVariantId),
        ]);
    }
}
