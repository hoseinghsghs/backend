<?php

namespace App\Services\Payments;

use App\Models\PaymentAttempt;
use Illuminate\Support\Facades\DB;

class MellatPaymentReconciliation
{
    public function __construct(private readonly MellatPaymentService $payments) {}

    public function reconcile(int $attemptId, int $staleMinutes = 5): string
    {
        $attempt = PaymentAttempt::query()->findOrFail($attemptId);

        if (! in_array($attempt->status, [
            PaymentAttempt::STATUS_CALLBACK_RECEIVED,
            PaymentAttempt::STATUS_VERIFIED,
            PaymentAttempt::STATUS_SETTLING,
        ], true)) {
            return $attempt->status;
        }

        if ($attempt->status === PaymentAttempt::STATUS_SETTLING) {
            $cutoff = now()->subMinutes(max(1, $staleMinutes));

            if ($attempt->updated_at && $attempt->updated_at->greaterThan($cutoff)) {
                return 'processing';
            }

            $reset = DB::transaction(function () use ($attempt, $cutoff) {
                $snapshot = PaymentAttempt::query()->findOrFail($attempt->id);
                $order = $snapshot->order()->lockForUpdate()->firstOrFail();
                $locked = PaymentAttempt::query()->whereKey($snapshot->id)->lockForUpdate()->firstOrFail();

                if (
                    $locked->status !== PaymentAttempt::STATUS_SETTLING
                    || ! $locked->updated_at
                    || $locked->updated_at->greaterThan($cutoff)
                    || $order->status === \App\Models\Order::STATUS_CANCELLED
                ) {
                    return false;
                }

                $locked->update(['status' => PaymentAttempt::STATUS_VERIFIED]);

                return true;
            });

            if (! $reset) {
                return 'processing';
            }

            $attempt->refresh();
        }

        if ($attempt->order()->value('status') === \App\Models\Order::STATUS_CANCELLED) {
            return 'manual_review';
        }

        $payload = $attempt->callback_payload ?? [];
        $saleReferenceId = $payload['SaleReferenceId'] ?? $attempt->sale_reference_id;

        if (! $saleReferenceId || ! $attempt->gateway_token) {
            return 'manual_review';
        }

        return $this->payments->handleCallback([
            'RefId' => $attempt->gateway_token,
            'ResCode' => '0',
            'SaleOrderId' => (string) ($payload['SaleOrderId'] ?? $attempt->merchant_order_id),
            'SaleReferenceId' => (string) $saleReferenceId,
            'FinalAmount' => (string) ($payload['FinalAmount'] ?? $attempt->amount_rial),
        ]);
    }
}
