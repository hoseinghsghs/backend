<?php

namespace App\Livewire\Storefront\Account;

use App\Models\Order;
use App\Services\Orders\OrderReturnService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.storefront')]
class CreateReturn extends Component
{
    public Order $order;
    public array $quantities = [];
    public array $itemReasons = [];
    public string $reason = '';

    public function mount(Order $order): void
    {
        $this->order = auth()->user()->orders()->with('items')->findOrFail($order->id);

        foreach ($this->order->items as $item) {
            $this->quantities[$item->id] = 0;
            $this->itemReasons[$item->id] = '';
        }
    }

    public function submit(OrderReturnService $returns): mixed
    {
        $this->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['required', 'integer', 'min:0', 'max:65535'],
            'itemReasons' => ['array'],
            'itemReasons.*' => ['nullable', 'string', 'max:250'],
        ]);

        $items = collect($this->quantities)
            ->map(fn ($quantity, $id) => [
                'order_item_id' => (int) $id,
                'quantity' => (int) $quantity,
                'reason' => $this->itemReasons[$id] ?? null,
            ])
            ->filter(fn ($item) => $item['quantity'] > 0)
            ->values()
            ->all();

        if ($items === []) {
            $this->addError('quantities', 'حداقل یک قلم و تعداد آن را برای مرجوعی انتخاب کنید.');
            return null;
        }

        try {
            $returns->request($this->order, (int) auth()->id(), $items, $this->reason);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
            return null;
        }

        session()->flash('success', 'درخواست مرجوعی شما ثبت شد و پس از بررسی نتیجه اعلام می‌شود.');

        return $this->redirect(route('store.account.returns'));
    }

    public function render()
    {
        return view('livewire.storefront.account.create-return');
    }
}
