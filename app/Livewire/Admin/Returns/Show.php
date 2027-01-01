<?php

namespace App\Livewire\Admin\Returns;

use App\Models\OrderReturn;
use App\Services\Orders\OrderReturnService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Show extends Component
{
    #[Locked]
    public int $returnId;

    public string $note = '';
    public string $refundReference = '';

    public function mount(int $returnId): void
    {
        $this->returnId = $returnId;
    }

    public function review(bool $approve, OrderReturnService $service): void
    {
        $this->validate(['note' => ['nullable', 'string', 'max:2000']]);
        $service->review($this->returnId, $approve, $this->note ?: null);
        session()->flash('return_success', $approve ? 'درخواست مرجوعی تأیید شد.' : 'درخواست مرجوعی رد شد.');
    }

    public function markReceived(OrderReturnService $service): void
    {
        $this->validate(['note' => ['nullable', 'string', 'max:2000']]);
        $service->markReceived($this->returnId, $this->note ?: null);
        session()->flash('return_success', 'دریافت کالا ثبت شد و کالا به موجودی قرنطینه منتقل شد.');
    }

    public function markRefunded(OrderReturnService $service): void
    {
        $this->validate([
            'refundReference' => ['required', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $service->markRefunded($this->returnId, $this->refundReference, $this->note ?: null);
        session()->flash('return_success', 'رسید بازپرداخت ثبت شد.');
    }

    public function render()
    {
        $return = OrderReturn::query()->with(['order', 'user', 'items.orderItem'])->findOrFail($this->returnId);
        return view('livewire.admin.returns.show', compact('return'));
    }
}
