<?php

namespace App\Livewire\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Dashboard extends Component
{
    public function logout(): mixed
    {
        Auth::logout();

        if (request()->hasSession()) {
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }

        return $this->redirectRoute('admin.login');
    }

    public function render()
    {
        return view('livewire.admin.dashboard', [
            'stats' => [
                'products' => Product::query()->count(),
                'active_products' => Product::query()->where('is_active', true)->count(),
                'variants' => ProductVariant::query()->count(),
                'categories' => Category::query()->count(),
                'brands' => Brand::query()->count(),
                'orders' => Order::query()->count(),
                'pending_orders' => Order::query()->where('status', Order::STATUS_PENDING_PAYMENT)->count(),
            ],
            'recentProducts' => Product::query()
                ->with('category')
                ->withCount('variants')
                ->latest()
                ->limit(6)
                ->get(),
        ]);
    }
}
