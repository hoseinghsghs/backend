<?php

namespace App\Livewire\Admin\Inventory;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public ?int $warehouseId = null;
    public ?int $selectedInventoryId = null;
    public string $direction = 'increase';
    public string $quantity = '';
    public string $note = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedWarehouseId(): void
    {
        $this->resetPage();
    }

    public function openAdjustment(int $inventoryId): void
    {
        Inventory::query()->findOrFail($inventoryId);
        $this->selectedInventoryId = $inventoryId;
        $this->direction = 'increase';
        $this->quantity = '';
        $this->note = '';
        $this->resetValidation();
    }

    public function closeAdjustment(): void
    {
        $this->selectedInventoryId = null;
        $this->resetValidation();
    }

    public function adjust(): void
    {
        $this->validate([
            'selectedInventoryId' => ['required', 'integer', 'exists:inventory,id'],
            'direction' => ['required', 'in:increase,decrease'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () {
            $inventory = Inventory::query()->lockForUpdate()->findOrFail($this->selectedInventoryId);
            $newQuantity = $this->direction === 'increase'
                ? $inventory->quantity + (int) $this->quantity
                : $inventory->quantity - (int) $this->quantity;

            if ($newQuantity < $inventory->reserved_quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'موجودی جدید نمی‌تواند از موجودی رزروشده کمتر باشد.',
                ]);
            }

            $inventory->update(['quantity' => $newQuantity]);
            InventoryMovement::create([
                'warehouse_id' => $inventory->warehouse_id,
                'product_variant_id' => $inventory->product_variant_id,
                'type' => $this->direction === 'increase' ? 'adjustment_in' : 'adjustment_out',
                'quantity' => (int) $this->quantity,
                'created_by' => auth()->id(),
                'note' => $this->note ?: null,
            ]);

            $product = $inventory->productVariant()->firstOrFail()->product()->firstOrFail();
            $product->forceFill([
                'stock' => Inventory::query()
                    ->whereIn('product_variant_id', $product->variants()->select('id'))
                    ->sum('quantity'),
            ])->save();
        });

        $this->closeAdjustment();
        session()->flash('inventory_success', 'موجودی با موفقیت اصلاح و در سوابق انبار ثبت شد.');
    }

    public function render()
    {
        $inventories = Inventory::query()
            ->with(['warehouse:id,name,code', 'productVariant:id,product_id,name,sku,price', 'productVariant.product:id,name,slug'])
            ->when($this->warehouseId, fn ($query) => $query->where('warehouse_id', $this->warehouseId))
            ->when($this->search !== '', function ($query) {
                $term = '%'.trim($this->search).'%';
                $query->whereHas('productVariant', fn ($variant) => $variant
                    ->where('sku', 'like', $term)
                    ->orWhereHas('product', fn ($product) => $product->where('name', 'like', $term)));
            })
            ->latest('updated_at')
            ->paginate(15);

        return view('livewire.admin.inventory.index', [
            'inventories' => $inventories,
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'totalUnits' => (int) Inventory::query()->sum('quantity'),
            'reservedUnits' => (int) Inventory::query()->sum('reserved_quantity'),
            'movements' => InventoryMovement::query()
                ->with(['productVariant.product:id,name', 'warehouse:id,name', 'creator:id,name'])
                ->latest('created_at')->limit(20)->get(),
        ]);
    }
}
