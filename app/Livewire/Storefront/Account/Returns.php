<?php

namespace App\Livewire\Storefront\Account;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.storefront')]
class Returns extends Component
{
    use WithPagination;

    public function render()
    {
        $returns = auth()->user()->orderReturns()
            ->with('order', 'items.orderItem')->latest()->paginate(10);

        return view('livewire.storefront.account.returns', compact('returns'));
    }
}
