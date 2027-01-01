<?php

namespace App\Livewire\Admin\Orders;

use App\Models\Order;
use App\Services\Orders\OrderWorkflowService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Show extends Component
{
    #[Locked]
    public int $orderId;

    public string $trackingCode = '';

    public function mount(int $order): void
    {
        $this->orderId = $order;
        $this->trackingCode = (string) (Order::query()->findOrFail($order)->tracking_code ?? '');
    }

    public function advance(string $nextStatus, OrderWorkflowService $workflow): void
    {
        $this->validate([
            'trackingCode' => ['nullable', 'string', 'max:100'],
        ]);

        $workflow->advance($this->orderId, $nextStatus, $this->trackingCode ?: null);
        session()->flash('order_success', 'وضعیت سفارش با موفقیت به‌روزرسانی شد.');
    }

    public function render()
    {
        $order = Order::query()
            ->with([
                'user:id,name,phone,email',
                'items',
                'paymentAttempts' => fn ($query) => $query->latest('id'),
            ])
            ->findOrFail($this->orderId);

        return view('livewire.admin.orders.show', compact('order'));
    }
}
