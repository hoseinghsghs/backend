<?php

namespace App\Services\Orders;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderWorkflowService
{
    public function advance(int $orderId, string $nextStatus, ?string $trackingCode = null): Order
    {
        return DB::transaction(function () use ($orderId, $nextStatus, $trackingCode) {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();

            $allowed = [
                Order::STATUS_PAID => Order::STATUS_PROCESSING,
                Order::STATUS_PROCESSING => Order::STATUS_SHIPPED,
                Order::STATUS_SHIPPED => Order::STATUS_DELIVERED,
            ];

            if (($allowed[$order->status] ?? null) !== $nextStatus) {
                throw ValidationException::withMessages([
                    'status' => 'این تغییر وضعیت برای سفارش انتخاب‌شده مجاز نیست.',
                ]);
            }

            if ($nextStatus === Order::STATUS_SHIPPED) {
                $trackingCode = trim((string) $trackingCode);

                if ($trackingCode === '' || mb_strlen($trackingCode) > 100) {
                    throw ValidationException::withMessages([
                        'trackingCode' => 'برای ارسال سفارش، کد رهگیری معتبر الزامی است.',
                    ]);
                }

                $reservations = InventoryMovement::query()
                    ->where('reference_type', Order::class)
                    ->where('reference_id', $order->id)
                    ->where('type', 'reservation')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($reservations->isEmpty()) {
                    throw ValidationException::withMessages([
                        'status' => 'برای این سفارش رزرو انبار پیدا نشد؛ ارسال به بررسی دستی نیاز دارد.',
                    ]);
                }

                $reservedByVariant = $reservations->groupBy('product_variant_id')
                    ->map(fn ($rows) => (int) $rows->sum('quantity'));
                foreach ($order->items()->get() as $item) {
                    if (($reservedByVariant[$item->product_variant_id] ?? 0) !== (int) $item->quantity) {
                        throw ValidationException::withMessages([
                            'status' => 'مقدار رزروشده با اقلام سفارش هم‌خوانی ندارد؛ ارسال به بررسی دستی نیاز دارد.',
                        ]);
                    }
                }

                $productIds = [];

                foreach ($reservations as $reservation) {
                    $inventory = Inventory::query()
                        ->where('warehouse_id', $reservation->warehouse_id)
                        ->where('product_variant_id', $reservation->product_variant_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (
                        $inventory->quantity < $reservation->quantity
                        || $inventory->reserved_quantity < $reservation->quantity
                    ) {
                        throw new \RuntimeException('موجودی فیزیکی با رزرو سفارش هم‌خوانی ندارد.');
                    }

                    $inventory->decrement('quantity', $reservation->quantity);
                    $inventory->decrement('reserved_quantity', $reservation->quantity);

                    InventoryMovement::create([
                        'warehouse_id' => $reservation->warehouse_id,
                        'product_variant_id' => $reservation->product_variant_id,
                        'type' => 'sale',
                        'quantity' => $reservation->quantity,
                        'reference_type' => Order::class,
                        'reference_id' => $order->id,
                        'created_by' => auth()->id(),
                        'note' => 'خروج کالا برای ارسال سفارش '.$order->order_number,
                    ]);

                    $productIds[] = $reservation->productVariant()->value('product_id');
                }

                foreach (array_unique(array_filter($productIds)) as $productId) {
                    $product = Product::query()->find($productId);

                    if ($product) {
                        $product->forceFill([
                            'stock' => (int) Inventory::query()
                                ->whereIn('product_variant_id', $product->variants()->select('id'))
                                ->sum('quantity'),
                        ])->save();
                    }
                }

                $order->tracking_code = $trackingCode;
            }

            $order->status = $nextStatus;
            $order->save();

            return $order->fresh(['items', 'user']);
        });
    }
}
