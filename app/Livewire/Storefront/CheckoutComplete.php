<?php

namespace App\Livewire\Storefront;

use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.storefront')]
class CheckoutComplete extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        $this->order = auth()->user()->orders()->with('items')->findOrFail($order->id);
    }

    public function render()
    {
        return view('livewire.storefront.checkout-complete');
    }
}
