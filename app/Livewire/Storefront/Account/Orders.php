<?php

namespace App\Livewire\Storefront\Account;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.storefront')]
class Orders extends Component
{
    use WithPagination;

    public function render()
    {
        $orders = auth()->user()->orders()->withCount('items')->latest()->paginate(10);

        return view('livewire.storefront.account.orders', compact('orders'));
    }
}
