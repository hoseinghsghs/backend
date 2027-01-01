<?php

namespace App\Livewire\Admin\Products;

use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = 'all';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function delete(int $productId): void
    {
        Product::query()->findOrFail($productId)->delete();
        session()->flash('success', 'محصول با موفقیت به سطل زباله منتقل شد.');
    }

    public function render()
    {
        $products = Product::query()
            ->with(['category:id,name', 'brand:id,name', 'images' => fn ($query) => $query->whereNull('product_variant_id')->orderBy('sort_order')])
            ->withCount('variants')
            ->withMin('variants as min_price', 'price')
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(fn ($builder) => $builder->where('name', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->when($this->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(12);

        return view('livewire.admin.products.index', compact('products'));
    }
}
