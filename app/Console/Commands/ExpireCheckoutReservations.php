<?php

namespace App\Console\Commands;

use App\Models\Inventory;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ExpireCheckoutReservations extends Command
{
    protected $signature = 'orders:expire-reservations {--limit=100}';

    protected $description = 'Release expired stock reservations for orders with no active payment attempt';

    public function handle(): int
    {
        $limit = min(max((int) $this->option('limit'), 1), 500);
        $expiredIds = Order::query()
            ->where('status', Order::STATUS_PENDING_PAYMENT)
            ->whereIn('payment_status', [Order::PAYMENT_UNPAID, Order::PAYMENT_FAILED])
            ->whereNotNull('reservation_expires_at')
            ->where('reservation_expires_at', '<=', now())
            ->whereDoesntHave('paymentAttempts', fn ($query) => $query->whereIn('status', [
                PaymentAttempt::STATUS_REQUESTING,
                PaymentAttempt::STATUS_REDIRECT_READY,
                PaymentAttempt::STATUS_CALLBACK_RECEIVED,
                PaymentAttempt::STATUS_VERIFYING,
                PaymentAttempt::STATUS_VERIFIED,
                PaymentAttempt::STATUS_SETTLING,
            ]))
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        $expired = 0;
        $errors = 0;

        foreach ($expiredIds as $orderId) {
            try {
                $wasExpired = DB::transaction(function () use ($orderId) {
                    $order = Order::query()->whereKey($orderId)->lockForUpdate()->first();

                    if (! $order
                        || $order->status !== Order::STATUS_PENDING_PAYMENT
                        || ! in_array($order->payment_status, [Order::PAYMENT_UNPAID, Order::PAYMENT_FAILED], true)
                        || ! $order->reservation_expires_at
                        || $order->reservation_expires_at->isFuture()
                        || $order->paymentAttempts()->whereIn('status', [
                            PaymentAttempt::STATUS_REQUESTING,
                            PaymentAttempt::STATUS_REDIRECT_READY,
                            PaymentAttempt::STATUS_CALLBACK_RECEIVED,
                            PaymentAttempt::STATUS_VERIFYING,
                            PaymentAttempt::STATUS_VERIFIED,
                            PaymentAttempt::STATUS_SETTLING,
                        ])->exists()) {
                        return false;
                    }

                    $reservations = InventoryMovement::query()
                        ->where('reference_type', Order::class)
                        ->where('reference_id', $order->id)
                        ->where('type', 'reservation')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    foreach ($reservations as $reservation) {
                        $alreadyReleased = InventoryMovement::query()
                            ->where('reference_type', Order::class)
                            ->where('reference_id', $order->id)
                            ->where('type', 'reservation_release')
                            ->where('warehouse_id', $reservation->warehouse_id)
                            ->where('product_variant_id', $reservation->product_variant_id)
                            ->sum('quantity');

                        $remaining = (int) $reservation->quantity - (int) $alreadyReleased;
                        if ($remaining <= 0) {
                            continue;
                        }

                        $inventory = Inventory::query()
                            ->where('warehouse_id', $reservation->warehouse_id)
                            ->where('product_variant_id', $reservation->product_variant_id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        if ($inventory->reserved_quantity < $remaining) {
                            throw new \RuntimeException('مقدار رزرو انبار با گردش ثبت‌شده هم‌خوانی ندارد.');
                        }

                        $inventory->decrement('reserved_quantity', $remaining);

                        InventoryMovement::create([
                            'warehouse_id' => $reservation->warehouse_id,
                            'product_variant_id' => $reservation->product_variant_id,
                            'type' => 'reservation_release',
                            'quantity' => $remaining,
                            'reference_type' => Order::class,
                            'reference_id' => $order->id,
                            'note' => 'آزادسازی خودکار رزرو منقضی‌شده سفارش '.$order->order_number,
                        ]);
                    }

                    $order->update([
                        'status' => Order::STATUS_CANCELLED,
                        'cancelled_at' => now(),
                    ]);

                    return true;
                });

                if ($wasExpired) {
                    $expired++;
                }
            } catch (Throwable $exception) {
                report($exception);
                $errors++;
                $this->warn("Order {$orderId} could not be expired.");
            }
        }

        $this->info("Expired: {$expired}; errors: {$errors}.");

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}
