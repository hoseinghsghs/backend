<?php

namespace App\Livewire\Admin\Returns;

use App\Models\OrderReturn;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class Index extends Component
{
    use WithPagination;

    public string $status = 'all';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $returns = OrderReturn::query()->with(['order:id,order_number', 'user:id,name,phone'])
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->latest('id')->paginate(15);

        return view('livewire.admin.returns.index', compact('returns'));
    }
}
