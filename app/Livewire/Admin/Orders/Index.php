<?php

namespace App\Livewire\Admin\Orders;

use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = 'all';
    public string $paymentStatus = 'all';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedPaymentStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $orders = Order::query()
            ->with('user:id,name,phone,email')
            ->withCount('items')
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($builder) use ($term) {
                    $builder->where('order_number', 'like', $term)
                        ->orWhere('recipient_name', 'like', $term)
                        ->orWhere('recipient_phone', 'like', $term)
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $term)->orWhere('phone', 'like', $term));
                });
            })
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->when($this->paymentStatus !== 'all', fn ($query) => $query->where('payment_status', $this->paymentStatus))
            ->latest('id')
            ->paginate(15);

        return view('livewire.admin.orders.index', [
            'orders' => $orders,
            'counts' => [
                'all' => Order::query()->count(),
                'pending' => Order::query()->where('status', Order::STATUS_PENDING_PAYMENT)->count(),
                'paid' => Order::query()->where('payment_status', Order::PAYMENT_PAID)->count(),
                'shipping' => Order::query()->whereIn('status', [Order::STATUS_PROCESSING, Order::STATUS_SHIPPED])->count(),
            ],
        ]);
    }
}
