<?php

namespace App\Console\Commands;

use App\Models\PaymentAttempt;
use App\Services\Payments\MellatPaymentReconciliation;
use Illuminate\Console\Command;
use Throwable;

class ReconcileMellatPayments extends Command
{
    protected $signature = 'payments:reconcile {--limit=100} {--stale-minutes=5}';

    protected $description = 'Retry pending Mellat verification and settlement attempts safely';

    public function handle(MellatPaymentReconciliation $reconciliation): int
    {
        $limit = min(max((int) $this->option('limit'), 1), 500);
        $staleMinutes = min(max((int) $this->option('stale-minutes'), 1), 1440);
        $cutoff = now()->subMinutes($staleMinutes);

        $attempts = PaymentAttempt::query()
            ->whereIn('status', [
                PaymentAttempt::STATUS_CALLBACK_RECEIVED,
                PaymentAttempt::STATUS_VERIFIED,
                PaymentAttempt::STATUS_SETTLING,
            ])
            ->where(function ($query) use ($cutoff) {
                $query->whereIn('status', [
                    PaymentAttempt::STATUS_CALLBACK_RECEIVED,
                    PaymentAttempt::STATUS_VERIFIED,
                ])->orWhere(function ($stale) use ($cutoff) {
                    $stale->where('status', PaymentAttempt::STATUS_SETTLING)
                        ->where('updated_at', '<=', $cutoff);
                });
            })
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $processed = 0;
        $settled = 0;
        $manualReview = 0;
        $failed = 0;

        foreach ($attempts as $attempt) {
            try {
                $result = $reconciliation->reconcile($attempt->id, $staleMinutes);
                $processed++;

                if ($result === 'settled') {
                    $settled++;
                } elseif ($result === 'manual_review') {
                    $manualReview++;
                }
            } catch (Throwable $exception) {
                report($exception);
                $failed++;
                $this->warn("Payment attempt {$attempt->id} needs another retry.");
            }
        }

        $this->info("Processed: {$processed}; settled: {$settled}; manual review: {$manualReview}; errors: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
