<?php

namespace App\Livewire\Storefront;

use App\Models\Category;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.storefront')]
class Home extends Component
{
    public function render()
    {
        $categories = Category::query()->where('is_active', true)
            ->whereNull('parent_id')->with(['children' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('sort_order')->take(8)->get();

        $products = Product::query()->where('is_active', true)->whereHas('activeVariants')
            ->with(['category:id,name,slug', 'images' => fn ($query) => $query->whereNull('product_variant_id')->orderByDesc('is_primary')->orderBy('sort_order'),
                'activeVariants.inventories'])
            ->withMin('activeVariants as min_price', 'price')
            ->latest()->take(8)->get();

        return view('livewire.storefront.home', compact('categories', 'products'));
    }
}
