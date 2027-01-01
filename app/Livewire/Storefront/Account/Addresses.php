<?php

namespace App\Livewire\Storefront\Account;

use App\Models\CustomerAddress;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.storefront')]
class Addresses extends Component
{
    public ?int $editingAddressId = null;
    public string $title = 'خانه';
    public string $recipientName = '';
    public string $phone = '';
    public string $province = '';
    public string $city = '';
    public string $addressLine = '';
    public string $postalCode = '';
    public bool $isDefault = false;

    public function edit(?int $id = null): void
    {
        $this->resetValidation();
        if (! $id) {
            $this->resetForm();
            return;
        }

        $address = auth()->user()->addresses()->findOrFail($id);
        $this->editingAddressId = $address->id;
        $this->title = $address->title ?: 'نشانی';
        $this->recipientName = $address->recipient_name;
        $this->phone = $address->phone;
        $this->province = $address->province;
        $this->city = $address->city;
        $this->addressLine = $address->address_line;
        $this->postalCode = (string) $address->postal_code;
        $this->isDefault = (bool) $address->is_default;
    }

    public function save(): void
    {
        $this->validate([
            'title' => ['required', 'string', 'max:80'],
            'recipientName' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'addressLine' => ['required', 'string', 'max:1000'],
            'postalCode' => ['nullable', 'string', 'max:20'],
            'isDefault' => ['boolean'],
        ]);

        DB::transaction(function () {
            $user = auth()->user();
            $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $address = $this->editingAddressId
                ? $user->addresses()->lockForUpdate()->findOrFail($this->editingAddressId)
                : new CustomerAddress(['user_id' => $user->id]);

            $makeDefault = $this->isDefault || ! $user->addresses()->exists()
                || ($address->exists && $address->is_default);

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $address->fill([
                'title' => trim($this->title),
                'recipient_name' => trim($this->recipientName),
                'phone' => trim($this->phone),
                'province' => trim($this->province),
                'city' => trim($this->city),
                'address_line' => trim($this->addressLine),
                'postal_code' => trim($this->postalCode) ?: null,
                'is_default' => $makeDefault,
            ]);
            $address->user_id = $user->id;
            $address->save();
        });

        session()->flash('address_success', 'نشانی با موفقیت ذخیره شد.');
        $this->resetForm();
    }

    public function setDefault(int $id): void
    {
        DB::transaction(function () use ($id) {
            $user = auth()->user();
            $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $address = $user->addresses()->lockForUpdate()->findOrFail($id);
            $user->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        session()->flash('address_success', 'نشانی پیش‌فرض تغییر کرد.');
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            $user = auth()->user();
            $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $address = $user->addresses()->lockForUpdate()->findOrFail($id);
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $next = $user->addresses()->latest('id')->first();
                if ($next) {
                    $next->update(['is_default' => true]);
                }
            }
        });

        if ($this->editingAddressId === $id) {
            $this->resetForm();
        }
        session()->flash('address_success', 'نشانی حذف شد.');
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingAddressId', 'recipientName', 'phone', 'province',
            'city', 'addressLine', 'postalCode',
        ]);
        $this->title = 'خانه';
        $this->isDefault = false;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.storefront.account.addresses', [
            'addresses' => auth()->user()->addresses()->orderByDesc('is_default')->latest('id')->get(),
        ]);
    }
}
