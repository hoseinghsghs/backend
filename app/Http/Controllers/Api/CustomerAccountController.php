<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerAccountController extends Controller
{
    public function addresses(Request $request)
    {
        return response()->json(['data' => $request->user()->addresses()->latest()->get()]);
    }

    public function storeAddress(Request $request)
    {
        $data = $this->validatedAddress($request);
        $address = DB::transaction(function () use ($request, $data) {
            $addresses = $request->user()->addresses();
            $makeDefault = (bool) ($data['is_default'] ?? false) || ! $addresses->exists();
            if ($makeDefault) $addresses->update(['is_default' => false]);
            return $addresses->create([...collect($data)->except('is_default')->all(), 'is_default' => $makeDefault]);
        });
        return response()->json(['data' => $address], 201);
    }

    public function updateAddress(Request $request, int $id)
    {
        $data = $this->validatedAddress($request);
        $address = $request->user()->addresses()->findOrFail($id);
        DB::transaction(function () use ($request, $address, $data) {
            $makeDefault = (bool) ($data['is_default'] ?? false);
            if ($makeDefault) $request->user()->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            $address->update([...collect($data)->except('is_default')->all(), 'is_default' => $makeDefault]);
        });
        return response()->json(['data' => $address->fresh()]);
    }

    public function destroyAddress(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $address = $request->user()->addresses()->lockForUpdate()->findOrFail($id);
            $wasDefault = $address->is_default;
            $address->delete();
            if ($wasDefault) $request->user()->addresses()->oldest('id')->first()?->update(['is_default' => true]);
        });
        return response()->json(['message' => 'آدرس با موفقیت حذف شد.']);
    }

    public function setDefaultAddress(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $address = $request->user()->addresses()->lockForUpdate()->findOrFail($id);
            $request->user()->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });
        return response()->json(['message' => 'آدرس پیش‌فرض تغییر کرد.']);
    }

    public function orders(Request $request)
    {
        $orders = $request->user()->orders()->with('items')->latest()
            ->paginate(min(max((int) $request->query('per_page', 10), 1), 50));
        return response()->json($orders);
    }

    public function showOrder(Request $request, int $id)
    {
        return response()->json(['data' => $request->user()->orders()->with('items')->findOrFail($id)]);
    }

    public function cancelOrder(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $order = $request->user()->orders()->lockForUpdate()->findOrFail($id);
            $paymentInProgress = $order->paymentAttempts()->whereIn('status', [
                PaymentAttempt::STATUS_REQUESTING,
                PaymentAttempt::STATUS_REDIRECT_READY,
                PaymentAttempt::STATUS_CALLBACK_RECEIVED,
                PaymentAttempt::STATUS_VERIFYING,
                PaymentAttempt::STATUS_VERIFIED,
                PaymentAttempt::STATUS_SETTLING,
            ])->exists();

            if ($order->status !== Order::STATUS_PENDING_PAYMENT
                || ! in_array($order->payment_status, [Order::PAYMENT_UNPAID, Order::PAYMENT_FAILED], true)
                || $paymentInProgress) {
                abort(422, 'این سفارش در وضعیت فعلی قابل لغو نیست.');
            }

            $reservations = InventoryMovement::query()
                ->where('reference_type', Order::class)->where('reference_id', $order->id)
                ->where('type', 'reservation')->lockForUpdate()->get();

            foreach ($reservations as $reservation) {
                $alreadyReleased = InventoryMovement::query()
                    ->where('reference_type', Order::class)->where('reference_id', $order->id)
                    ->where('type', 'reservation_release')
                    ->where('warehouse_id', $reservation->warehouse_id)
                    ->where('product_variant_id', $reservation->product_variant_id)
                    ->sum('quantity');
                $remaining = (int) $reservation->quantity - (int) $alreadyReleased;
                if ($remaining <= 0) continue;

                $inventory = Inventory::query()
                    ->where('warehouse_id', $reservation->warehouse_id)
                    ->where('product_variant_id', $reservation->product_variant_id)
                    ->lockForUpdate()->firstOrFail();
                if ($inventory->reserved_quantity < $remaining) {
                    throw new \RuntimeException('رزرو موجودی با مقدار ثبت‌شده هم‌خوانی ندارد.');
                }
                $inventory->decrement('reserved_quantity', $remaining);
                InventoryMovement::create([
                    'warehouse_id' => $reservation->warehouse_id,
                    'product_variant_id' => $reservation->product_variant_id,
                    'type' => 'reservation_release',
                    'quantity' => $remaining,
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'note' => 'آزادسازی رزرو سفارش '.$order->order_number,
                ]);
            }

            $order->update(['status' => Order::STATUS_CANCELLED, 'cancelled_at' => now()]);
        });

        return response()->json(['message' => 'سفارش لغو شد و موجودی رزروشده آزاد شد.']);
    }

    private function validatedAddress(Request $request): array
    {
        return $request->validate([
            'title' => ['nullable', 'string', 'max:80'],
            'recipient_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'address_line' => ['required', 'string', 'max:1000'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
    }
}
