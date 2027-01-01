<?php

namespace App\Services\Orders;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderReturnService
{
    public function request(Order $order, int $userId, array $items, string $reason): OrderReturn
    {
        return DB::transaction(function () use ($order, $userId, $items, $reason) {
            $lockedOrder = Order::query()->whereKey($order->id)->where('user_id', $userId)->lockForUpdate()->firstOrFail();
            $windowDays = max(1, (int) config('returns.window_days', 7));
            if ($lockedOrder->status !== Order::STATUS_DELIVERED || ! $lockedOrder->delivered_at
                || $lockedOrder->delivered_at->lt(now()->subDays($windowDays))) {
                throw ValidationException::withMessages(['order' => 'درخواست مرجوعی فقط تا مهلت مجاز پس از تحویل سفارش امکان‌پذیر است.']);
            }

            $orderItems = $lockedOrder->items()->lockForUpdate()->get()->keyBy('id');
            $lineSubtotal = (int) $orderItems->sum('line_total');
            if ($lineSubtotal < 1 || $lockedOrder->discount_total > $lineSubtotal) {
                throw ValidationException::withMessages(['order' => 'محاسبه مبلغ بازپرداخت سفارش نیازمند بررسی دستی است.']);
            }

            $normalized = [];
            $totalRefund = 0;
            foreach ($items as $requested) {
                $item = $orderItems->get((int) $requested['order_item_id']);
                if (! $item || (int) $requested['quantity'] < 1) {
                    throw ValidationException::withMessages(['items' => 'یکی از اقلام انتخاب‌شده معتبر نیست.']);
                }
                $alreadyRequested = OrderReturnItem::query()->where('order_item_id', $item->id)
                    ->whereHas('returnRequest', fn ($query) => $query->whereIn('status', [
                        OrderReturn::STATUS_REQUESTED, OrderReturn::STATUS_APPROVED, OrderReturn::STATUS_RECEIVED,
                    ]))->sum('quantity');
                $quantity = (int) $requested['quantity'];
                if ($alreadyRequested + $quantity > $item->quantity) {
                    throw ValidationException::withMessages(['items' => 'تعداد مرجوعی از تعداد خریداری‌شده بیشتر است.']);
                }
                $lineDiscount = intdiv((int) $lockedOrder->discount_total * (int) $item->line_total, $lineSubtotal);
                $netLineTotal = max(0, (int) $item->line_total - $lineDiscount);
                if ($netLineTotal > intdiv(PHP_INT_MAX, $quantity)) {
                    throw ValidationException::withMessages(['items' => 'مبلغ مرجوعی خارج از محدوده مجاز است.']);
                }
                $refund = intdiv($netLineTotal * $quantity, (int) $item->quantity);
                if ($totalRefund > PHP_INT_MAX - $refund) {
                    throw ValidationException::withMessages(['items' => 'مبلغ کل مرجوعی خارج از محدوده مجاز است.']);
                }
                $totalRefund += $refund;
                $normalized[] = ['order_item_id' => $item->id, 'quantity' => $quantity,
                    'reason' => $requested['reason'] ?? null, 'refund_amount' => $refund];
            }
            if ($normalized === []) {
                throw ValidationException::withMessages(['items' => 'حداقل یک قلم برای مرجوعی انتخاب کنید.']);
            }
            $return = OrderReturn::create([
                'order_id' => $lockedOrder->id, 'user_id' => $userId,
                'status' => OrderReturn::STATUS_REQUESTED, 'refund_status' => OrderReturn::REFUND_NOT_STARTED,
                'refund_amount' => $totalRefund, 'reason' => $reason,
            ]);
            $return->items()->createMany($normalized);
            return $return->load('items.orderItem');
        });
    }

    public function review(int $returnId, bool $approve, ?string $note = null): OrderReturn
    {
        return DB::transaction(function () use ($returnId, $approve, $note) {
            $return = OrderReturn::query()->whereKey($returnId)->lockForUpdate()->firstOrFail();
            if ($return->status !== OrderReturn::STATUS_REQUESTED) {
                throw ValidationException::withMessages(['status' => 'این درخواست قبلاً بررسی شده است.']);
            }
            $return->update([
                'status' => $approve ? OrderReturn::STATUS_APPROVED : OrderReturn::STATUS_REJECTED,
                'refund_status' => OrderReturn::REFUND_NOT_STARTED,
                'admin_note' => $note, 'reviewed_at' => now(),
            ]);
            return $return->fresh(['items.orderItem', 'order']);
        });
    }

    public function markReceived(int $returnId, ?string $note = null): OrderReturn
    {
        return DB::transaction(function () use ($returnId, $note) {
            $return = OrderReturn::query()->whereKey($returnId)->lockForUpdate()->firstOrFail();
            if ($return->status !== OrderReturn::STATUS_APPROVED) {
                throw ValidationException::withMessages(['status' => 'فقط درخواست تأییدشده قابل ثبت به‌عنوان کالای دریافت‌شده است.']);
            }
            $warehouse = Warehouse::query()->where('code', 'MAIN')->where('is_active', true)->lockForUpdate()->firstOrFail();
            foreach ($return->items()->with('orderItem')->get() as $returnItem) {
                $variantId = $returnItem->orderItem->product_variant_id;
                $inventory = Inventory::query()->where('warehouse_id', $warehouse->id)
                    ->where('product_variant_id', $variantId)->lockForUpdate()->first();
                if (! $inventory) {
                    $inventory = Inventory::create([
                        'warehouse_id' => $warehouse->id, 'product_variant_id' => $variantId,
                        'quantity' => 0, 'reserved_quantity' => 0, 'quarantined_quantity' => 0,
                    ]);
                }
                // کالای برگشتی فیزیکی وارد انبار می‌شود، اما تا کنترل کیفیت قابل فروش نیست.
                $inventory->increment('quantity', $returnItem->quantity);
                $inventory->increment('quarantined_quantity', $returnItem->quantity);

                $product = $returnItem->orderItem->product()->first();
                if ($product) {
                    $product->forceFill([
                        'stock' => (int) Inventory::query()
                            ->whereIn('product_variant_id', $product->variants()->select('id'))
                            ->sum('quantity'),
                    ])->save();
                }
                InventoryMovement::create([
                    'warehouse_id' => $warehouse->id, 'product_variant_id' => $variantId,
                    'type' => 'return_in', 'quantity' => $returnItem->quantity,
                    'reference_type' => OrderReturn::class, 'reference_id' => $return->id,
                    'created_by' => auth()->id(), 'note' => 'ورود کالای مرجوعی به قرنطینه؛ تا تأیید کنترل کیفیت قابل فروش نیست',
                ]);
            }
            $return->update([
                'status' => OrderReturn::STATUS_RECEIVED, 'refund_status' => OrderReturn::REFUND_PENDING,
                'received_at' => now(), 'admin_note' => $note ?? $return->admin_note,
            ]);
            return $return->fresh(['items.orderItem', 'order']);
        });
    }

    public function markRefunded(int $returnId, string $reference, ?string $note = null): OrderReturn
    {
        $reference = trim($reference);
        if ($reference === '') {
            throw ValidationException::withMessages(['refundReference' => 'شماره رسید بازپرداخت الزامی است.']);
        }
        return DB::transaction(function () use ($returnId, $reference, $note) {
            $return = OrderReturn::query()->whereKey($returnId)->lockForUpdate()->firstOrFail();
            if ($return->status !== OrderReturn::STATUS_RECEIVED || $return->refund_status !== OrderReturn::REFUND_PENDING) {
                throw ValidationException::withMessages(['status' => 'بازپرداخت فقط پس از دریافت کالای مرجوعی قابل ثبت است.']);
            }
            $return->update([
                'refund_status' => OrderReturn::REFUND_REFUNDED, 'refund_reference' => $reference,
                'refunded_at' => now(),
                'admin_note' => trim(($return->admin_note ? $return->admin_note."\n" : '').($note ?? '')),
            ]);
            return $return->fresh(['items.orderItem', 'order']);
        });
    }
}
