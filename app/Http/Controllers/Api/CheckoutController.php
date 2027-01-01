<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'address_id' => ['required', 'integer'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.variant_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $idempotencyKey = trim((string) $request->header('Idempotency-Key'));
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 100) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'هدر Idempotency-Key الزامی و حداکثر ۱۰۰ کاراکتر است.',
            ]);
        }

        $user = $request->user();

        $order = DB::transaction(function () use ($data, $idempotencyKey, $user) {
            // Serialize checkout requests for this customer so the same key cannot create two orders.
            $lockedUser = $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $existingOrder = Order::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existingOrder) {
                if ($existingOrder->user_id !== $lockedUser->id) {
                    abort(409, 'این کلید درخواست قبلاً استفاده شده است.');
                }

                return $existingOrder->load('items');
            }

            $address = $lockedUser->addresses()->whereKey($data['address_id'])->firstOrFail();
            $subtotal = 0;
            $preparedItems = [];

            foreach ($data['items'] as $item) {
                $variant = ProductVariant::query()
                    ->with('product')
                    ->whereKey($item['variant_id'])
                    ->where('is_active', true)
                    ->whereHas('product', fn ($query) => $query->where('is_active', true))
                    ->lockForUpdate()
                    ->first();

                if (! $variant || ! $variant->product || $variant->product->trashed()) {
                    throw ValidationException::withMessages([
                        'items' => 'یکی از تنوع‌های انتخاب‌شده دیگر قابل خرید نیست.',
                    ]);
                }

                $remaining = (int) $item['quantity'];
                $inventories = Inventory::query()
                    ->where('product_variant_id', $variant->id)
                    ->whereHas('warehouse', fn ($query) => $query->where('is_active', true))
                    ->orderBy('warehouse_id')
                    ->lockForUpdate()
                    ->get();

                $available = $inventories->sum(
                    fn (Inventory $inventory) => $inventory->quantity - $inventory->reserved_quantity
                );

                if ($available < $remaining) {
                    throw ValidationException::withMessages([
                        'items' => "موجودی تنوع «{$variant->name}» کافی نیست.",
                    ]);
                }

                $lineTotal = $variant->price * $remaining;
                $subtotal += $lineTotal;
                $preparedItems[] = [
                    'variant' => $variant,
                    'quantity' => $remaining,
                    'line_total' => $lineTotal,
                    'inventories' => $inventories,
                ];
            }

            // Shipping is intentionally zero until a server-side shipping tariff is configured.
            $shippingFee = 0;
            $order = Order::create([
                'user_id' => $lockedUser->id,
                'order_number' => 'ORD-'.Str::upper((string) Str::ulid()),
                'status' => Order::STATUS_PENDING_PAYMENT,
                'payment_status' => Order::PAYMENT_UNPAID,
                'subtotal' => $subtotal,
                'discount_total' => 0,
                'shipping_fee' => $shippingFee,
                'total' => $subtotal + $shippingFee,
                'currency' => 'IRT',
                'recipient_name' => $address->recipient_name,
                'recipient_phone' => $address->phone,
                'province' => $address->province,
                'city' => $address->city,
                'address_line' => $address->address_line,
                'postal_code' => $address->postal_code,
                'customer_note' => $data['customer_note'] ?? null,
                'idempotency_key' => $idempotencyKey,
                'placed_at' => now(),
            ]);

            foreach ($preparedItems as $prepared) {
                $variant = $prepared['variant'];
                $order->items()->create([
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_name' => $variant->name,
                    'sku' => $variant->sku,
                    'unit_price' => $variant->price,
                    'quantity' => $prepared['quantity'],
                    'line_total' => $prepared['line_total'],
                ]);

                $remaining = $prepared['quantity'];
                foreach ($prepared['inventories'] as $inventory) {
                    if ($remaining === 0) {
                        break;
                    }

                    $availableHere = $inventory->quantity - $inventory->reserved_quantity;
                    $reserveHere = min($availableHere, $remaining);
                    if ($reserveHere <= 0) {
                        continue;
                    }

                    $inventory->increment('reserved_quantity', $reserveHere);
                    InventoryMovement::create([
                        'warehouse_id' => $inventory->warehouse_id,
                        'product_variant_id' => $variant->id,
                        'type' => 'reservation',
                        'quantity' => $reserveHere,
                        'reference_type' => Order::class,
                        'reference_id' => $order->id,
                        'note' => 'رزرو موجودی برای سفارش '.$order->order_number,
                    ]);

                    $remaining -= $reserveHere;
                }
            }

            return $order->load('items');
        });

        return response()->json(['data' => $order], $order->wasRecentlyCreated ? 201 : 200);
    }
}
