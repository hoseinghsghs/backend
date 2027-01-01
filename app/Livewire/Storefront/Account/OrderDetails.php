<?php

namespace App\Livewire\Storefront\Account;

use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.storefront')]
class OrderDetails extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        $this->order = auth()->user()->orders()->with('items', 'paymentAttempts')->findOrFail($order->id);
    }

    public function render()
    {
        return view('livewire.storefront.account.order-details');
    }
}
