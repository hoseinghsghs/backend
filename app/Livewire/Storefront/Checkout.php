<?php

namespace App\Livewire\Storefront;

use App\Models\ProductVariant;
use App\Services\Orders\CheckoutService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.storefront')]
class Checkout extends Component
{
    public string $addressId = '';
    public bool $addingAddress = false;
    public string $customerNote = '';
    public array $address = [
        'title' => 'خانه',
        'recipient_name' => '',
        'phone' => '',
        'province' => '',
        'city' => '',
        'address_line' => '',
        'postal_code' => '',
    ];

    public function mount(): void
    {
        $cart = session('store_cart', []);
        $fingerprint = hash('sha256', json_encode($cart));
        $checkoutKey = session('checkout_idempotency');

        if (! is_array($checkoutKey) || ($checkoutKey['fingerprint'] ?? null) !== $fingerprint) {
            session()->put('checkout_idempotency', [
                'fingerprint' => $fingerprint,
                'key' => (string) Str::uuid(),
            ]);
        }

        $default = Auth::user()->addresses()->where('is_default', true)->first()
            ?? Auth::user()->addresses()->latest('id')->first();

        if ($default) {
            $this->addressId = (string) $default->id;
            $this->address['recipient_name'] = $default->recipient_name;
            $this->address['phone'] = $default->phone;
        } else {
            $this->addingAddress = true;
        }
    }

    public function saveAddress(): void
    {
        $data = $this->validate([
            'address.title' => ['nullable', 'string', 'max:80'],
            'address.recipient_name' => ['required', 'string', 'max:150'],
            'address.phone' => ['required', 'string', 'max:20'],
            'address.province' => ['required', 'string', 'max:100'],
            'address.city' => ['required', 'string', 'max:100'],
            'address.address_line' => ['required', 'string', 'max:1000'],
            'address.postal_code' => ['nullable', 'string', 'max:20'],
        ])['address'];

        $addresses = Auth::user()->addresses();
        if (! $addresses->exists()) {
            $data['is_default'] = true;
        }

        $saved = $addresses->create($data);
        $this->addressId = (string) $saved->id;
        $this->addingAddress = false;
    }

    public function placeOrder(CheckoutService $checkout): mixed
    {
        $this->validate([
            'addressId' => ['required', 'integer'],
            'customerNote' => ['nullable', 'string', 'max:1000'],
        ]);

        $cart = session('store_cart', []);
        if (empty($cart)) {
            $this->addError('cart', 'سبد خرید خالی است.');
            return null;
        }

        $address = Auth::user()->addresses()->findOrFail((int) $this->addressId);
        $items = [];

        foreach ($cart as $id => $quantity) {
            $items[] = ['variant_id' => (int) $id, 'quantity' => (int) $quantity];
        }

        // کلید سفارش به نشانی و سبد وابسته است تا تغییر نشانی سفارش قبلی را تکرار نکند.
        $fingerprint = hash('sha256', json_encode([
            'address_id' => $address->id,
            'items' => $items,
        ]));
        $checkoutState = session('checkout_idempotency');
        $checkoutKey = is_array($checkoutState) ? ($checkoutState['key'] ?? null) : null;

        if (! is_string($checkoutKey) || $checkoutKey === ''
            || ($checkoutState['fingerprint'] ?? null) !== $fingerprint) {
            $checkoutKey = (string) Str::uuid();
            session()->put('checkout_idempotency', [
                'fingerprint' => $fingerprint,
                'key' => $checkoutKey,
            ]);
        }

        $result = $checkout->createOrder(Auth::user(), [
            'address_id' => $address->id,
            'items' => $items,
            'customer_note' => $this->customerNote,
        ], $checkoutKey);

        session()->forget('store_cart');
        session()->forget('checkout_idempotency');

        return $this->redirect(route('store.checkout.complete', $result['order']->id));
    }

    public function render()
    {
        $cart = session('store_cart', []);
        $variants = ProductVariant::whereIn('id', array_keys($cart))
            ->where('is_active', true)
            ->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->with(['product', 'inventories'])->get()->keyBy('id');

        $items = [];
        $total = 0;

        foreach ($cart as $id => $quantity) {
            $variant = $variants->get((int) $id);
            if (! $variant) {
                continue;
            }

            $available = (int) $variant->inventories->sum(
                fn ($inventory) => $inventory->quantity - $inventory->reserved_quantity - $inventory->quarantined_quantity
            );
            $quantity = min((int) $quantity, max(0, $available));

            if ($quantity < 1) {
                continue;
            }

            $lineTotal = $variant->price * $quantity;
            $total += $lineTotal;
            $items[] = ['variant' => $variant, 'quantity' => $quantity, 'line_total' => $lineTotal];
        }

        $shippingFee = (int) config('checkout.shipping_fee', 0);

        return view('livewire.storefront.checkout', [
            'items' => $items,
            'subtotal' => $total,
            'shippingFee' => $shippingFee,
            'total' => $total + $shippingFee,
            'addresses' => Auth::user()->addresses()->latest('id')->get(),
        ]);
    }
}
