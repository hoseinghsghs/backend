<?php

namespace App\Livewire\Storefront\Products;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.storefront')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $category = '';
    public string $sort = 'latest';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedCategory(): void { $this->resetPage(); }
    public function updatedSort(): void { $this->resetPage(); }

    public function render()
    {
        $query = Product::query()->where('is_active', true)->whereHas('activeVariants')
            ->with(['category:id,name,slug', 'images' => fn ($images) => $images->whereNull('product_variant_id')->orderByDesc('is_primary')->orderBy('sort_order'),
                'activeVariants.inventories'])
            ->withMin('activeVariants as min_price', 'price');

        if (trim($this->search) !== '') {
            $term = '%'.$this->normalize($this->search).'%';
            $query->where(fn (Builder $builder) => $builder->where('name', 'like', $term)
                ->orWhere('short_description', 'like', $term)
                ->orWhereHas('activeVariants', fn (Builder $variants) => $variants->where('sku', 'like', $term)));
        }

        if ($this->category !== '') {
            $category = Category::query()->where('is_active', true)->where('slug', $this->category)->first();
            if ($category) {
                $ids = collect([$category->id])->merge($category->children()->where('is_active', true)->pluck('id'));
                $query->whereIn('category_id', $ids);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        match ($this->sort) {
            'price_asc' => $query->orderBy('min_price'),
            'price_desc' => $query->orderByDesc('min_price'),
            'name_asc' => $query->orderBy('name'),
            default => $query->latest(),
        };

        $products = $query->paginate(12);
        $categories = Category::query()->where('is_active', true)->whereNull('parent_id')->orderBy('sort_order')->get();

        return view('livewire.storefront.products.index', compact('products', 'categories'));
    }

    private function normalize(string $value): string
    {
        return strtr(trim($value), ['ي' => 'ی', 'ك' => 'ک']);
    }
}
