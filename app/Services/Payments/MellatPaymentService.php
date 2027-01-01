<?php
namespace App\Services\Payments;
use App\Contracts\Payments\MellatGateway;
use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Support\Facades\DB;
use App\Exceptions\GatewayUnavailableException;
use RuntimeException;
use Throwable;
class MellatPaymentService {
    public function __construct(private readonly MellatGateway $gateway) {}
    public function initiate(Order $customerOrder, string $key): PaymentAttempt {
        $attempt = DB::transaction(function () use ($customerOrder, $key) {
            $order = Order::query()->whereKey($customerOrder->id)->lockForUpdate()->firstOrFail();
            $existing = PaymentAttempt::where('order_id',$order->id)->where('idempotency_key',$key)->first();
            if ($existing) {
                if ($existing->status === PaymentAttempt::STATUS_REDIRECT_READY) return $existing;
                abort(409, 'این کلید درخواست قبلاً استفاده شده است؛ برای تلاش جدید کلید تازه‌ای ارسال کنید.');
            }
            if ($order->reservation_expires_at && $order->reservation_expires_at->isPast()) {
                abort(409, 'مهلت نگهداری موجودی این سفارش تمام شده است؛ سفارش تازه‌ای ثبت کنید.');
            }
            if ($order->status !== Order::STATUS_PENDING_PAYMENT ||
                !in_array($order->payment_status, [Order::PAYMENT_UNPAID, Order::PAYMENT_FAILED], true)) {
                abort(409, 'این سفارش در وضعیت فعلی قابل پرداخت نیست.');
            }
            $active = PaymentAttempt::where('order_id',$order->id)->whereIn('status',[
                PaymentAttempt::STATUS_REQUESTING,PaymentAttempt::STATUS_REDIRECT_READY,
                PaymentAttempt::STATUS_CALLBACK_RECEIVED,PaymentAttempt::STATUS_VERIFYING,
                PaymentAttempt::STATUS_VERIFIED,PaymentAttempt::STATUS_SETTLING,
            ])->exists();
            if ($active) abort(409, 'برای این سفارش یک تلاش پرداخت فعال وجود دارد.');
            $toman = (int) $order->total;
            if ($toman <= 0 || $toman > intdiv(PHP_INT_MAX,10)) abort(422,'مبلغ سفارش برای پرداخت معتبر نیست.');
            $attempt = PaymentAttempt::create([
                'order_id'=>$order->id,'gateway'=>PaymentAttempt::GATEWAY_MELLAT,
                'status'=>PaymentAttempt::STATUS_REQUESTING,'amount_toman'=>$toman,
                'amount_rial'=>$toman*10,'idempotency_key'=>$key,
            ]);
            $attempt->update(['merchant_order_id'=>$attempt->id]);
            $order->update(['payment_status'=>Order::PAYMENT_PENDING]);
            return $attempt->fresh();
        });
        if ($attempt->status === PaymentAttempt::STATUS_REDIRECT_READY) return $attempt;
        try {
            $token = $this->gateway->requestPayment(
                $attempt->amount_rial,$attempt->merchant_order_id,route('payments.mellat.callback')
            );
            $attempt->update([
                'gateway_token'=>$token,'status'=>PaymentAttempt::STATUS_REDIRECT_READY,
                'requested_at'=>now(),'gateway_message'=>null,
            ]);
            return $attempt->fresh();
        } catch (Throwable $exception) {
            report($exception);
            DB::transaction(function () use ($attempt) {
                $locked = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->first();
                $order = Order::whereKey($attempt->order_id)->lockForUpdate()->first();
                if ($locked && $locked->status === PaymentAttempt::STATUS_REQUESTING) {
                    $locked->update(['status'=>PaymentAttempt::STATUS_FAILED,'failed_at'=>now(),'gateway_message'=>'خطا در ایجاد درخواست پرداخت']);
                }
                if ($order && $order->payment_status === Order::PAYMENT_PENDING) $order->update(['payment_status'=>Order::PAYMENT_FAILED]);
            });
            throw new GatewayUnavailableException('امکان اتصال به درگاه پرداخت وجود ندارد.', previous:$exception);
        }
    }
    public function handleCallback(array $data): string {
        $attemptSnapshot = PaymentAttempt::where('gateway',PaymentAttempt::GATEWAY_MELLAT)
            ->where('merchant_order_id',(int)$data['SaleOrderId'])->firstOrFail();
        $transition = DB::transaction(function () use ($data,$attemptSnapshot) {
            $order = Order::whereKey($attemptSnapshot->order_id)->lockForUpdate()->firstOrFail();
            $attempt = PaymentAttempt::whereKey($attemptSnapshot->id)->lockForUpdate()->firstOrFail();
            if (!$attempt->gateway_token || !hash_equals($attempt->gateway_token,(string)$data['RefId'])) abort(422,'شناسه بازگشت درگاه معتبر نیست.');
            if ((int)$data['SaleOrderId'] !== (int)$attempt->merchant_order_id) abort(422,'شناسه سفارش درگاه مطابقت ندارد.');
            if (isset($data['FinalAmount']) && (int)$data['FinalAmount'] !== $attempt->amount_rial) abort(422,'مبلغ درگاه با مبلغ سفارش مطابقت ندارد.');
            if ($attempt->status === PaymentAttempt::STATUS_SETTLED) return 'settled';
            $attempt->update([
                'sale_order_id'=>(int)$data['SaleOrderId'],'sale_reference_id'=>isset($data['SaleReferenceId'])?(string)$data['SaleReferenceId']:null,
                'response_code'=>(string)$data['ResCode'],
                'callback_payload'=>[
                    'ResCode'=>(string)$data['ResCode'],'SaleOrderId'=>(string)$data['SaleOrderId'],
                    'SaleReferenceId'=>isset($data['SaleReferenceId'])?(string)$data['SaleReferenceId']:null,
                    'FinalAmount'=>isset($data['FinalAmount'])?(string)$data['FinalAmount']:null,
                ],
            ]);
            if ((string)$data['ResCode'] !== '0') {
                if (in_array($attempt->status,[PaymentAttempt::STATUS_VERIFIED,PaymentAttempt::STATUS_SETTLING],true)) return 'processing';
                $attempt->update(['status'=>PaymentAttempt::STATUS_FAILED,'failed_at'=>now(),'gateway_message'=>'پرداخت توسط درگاه ناموفق اعلام شد.']);
                if ($order->payment_status === Order::PAYMENT_PENDING) $order->update(['payment_status'=>Order::PAYMENT_FAILED]);
                return 'failed';
            }
            if (in_array($attempt->status,[PaymentAttempt::STATUS_VERIFYING,PaymentAttempt::STATUS_SETTLING],true)) return 'processing';
            if ($attempt->status === PaymentAttempt::STATUS_VERIFIED) {
                $attempt->update(['status'=>PaymentAttempt::STATUS_SETTLING]);
                return 'settle';
            }
            if (!in_array($attempt->status,[PaymentAttempt::STATUS_REDIRECT_READY,PaymentAttempt::STATUS_CALLBACK_RECEIVED],true)) {
                abort(409,'وضعیت تلاش پرداخت برای تأیید مناسب نیست.');
            }
            $attempt->update(['status'=>PaymentAttempt::STATUS_VERIFYING]);
            return 'verify';
        });
        if (in_array($transition,['settled','failed','processing'],true)) return $transition;
        if ($transition === 'verify') {
            try {
                $verify = $this->gateway->verifyPayment(
                    $attemptSnapshot->merchant_order_id,(int)$data['SaleOrderId'],(int)$data['SaleReferenceId']
                );
            } catch (Throwable $exception) {
                report($exception);
                PaymentAttempt::whereKey($attemptSnapshot->id)->update([
                    'status'=>PaymentAttempt::STATUS_CALLBACK_RECEIVED,
                    'gateway_message'=>'ارتباط برای تأیید تراکنش موقتاً برقرار نشد.',
                ]);
                throw new GatewayUnavailableException('تأیید پرداخت موقتاً ناموفق بود؛ وضعیت سفارش در حال بررسی است.',previous:$exception);
            }
            if ($verify !== '0') {
                $this->markFailed($attemptSnapshot->id,$verify,'تأیید تراکنش توسط بانک ناموفق بود.');
                return 'failed';
            }
            PaymentAttempt::whereKey($attemptSnapshot->id)->update([
                'status'=>PaymentAttempt::STATUS_VERIFIED,'verified_at'=>now(),
                'response_code'=>$verify,'gateway_message'=>null,
            ]);
        }
        $attempt = PaymentAttempt::findOrFail($attemptSnapshot->id);
        if ($attempt->status === PaymentAttempt::STATUS_VERIFIED) {
            $changed = PaymentAttempt::whereKey($attempt->id)->where('status',PaymentAttempt::STATUS_VERIFIED)
                ->update(['status'=>PaymentAttempt::STATUS_SETTLING]);
            if (!$changed) return 'processing';
        }
        try {
            $settle = $this->gateway->settlePayment(
                $attempt->merchant_order_id,(int)$data['SaleOrderId'],(int)$data['SaleReferenceId']
            );
        } catch (Throwable $exception) {
            report($exception);
            PaymentAttempt::whereKey($attempt->id)->where('status',PaymentAttempt::STATUS_SETTLING)->update([
                'status'=>PaymentAttempt::STATUS_VERIFIED,
                'gateway_message'=>'تأیید بانک انجام شد اما ارتباط تسویه موقتاً برقرار نشد.',
            ]);
            return 'settlement_pending';
        }
        if ($settle !== '0') {
            PaymentAttempt::whereKey($attempt->id)->where('status',PaymentAttempt::STATUS_SETTLING)->update([
                'status'=>PaymentAttempt::STATUS_VERIFIED,'response_code'=>$settle,
                'gateway_message'=>'تأیید بانک انجام شد اما تسویه نیازمند پیگیری است.',
            ]);
            return 'settlement_pending';
        }
        DB::transaction(function () use ($attempt,$settle) {
            $order = Order::whereKey($attempt->order_id)->lockForUpdate()->firstOrFail();
            $locked = PaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === PaymentAttempt::STATUS_SETTLED) return;
            if ($order->status === Order::STATUS_CANCELLED) throw new RuntimeException('سفارش لغو شده نمی‌تواند پرداخت‌شده ثبت شود.');
            $locked->update(['status'=>PaymentAttempt::STATUS_SETTLED,'settled_at'=>now(),'response_code'=>$settle,'gateway_message'=>null]);
            $order->update(['status'=>Order::STATUS_PAID,'payment_status'=>Order::PAYMENT_PAID,'paid_at'=>now()]);
        });
        return 'settled';
    }
    private function markFailed(int $id,string $code,string $message): void {
        DB::transaction(function () use ($id,$code,$message) {
            $snapshot = PaymentAttempt::findOrFail($id);
            $order = Order::whereKey($snapshot->order_id)->lockForUpdate()->firstOrFail();
            $attempt = PaymentAttempt::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($attempt->status === PaymentAttempt::STATUS_SETTLED) return;
            $attempt->update(['status'=>PaymentAttempt::STATUS_FAILED,'response_code'=>$code,'gateway_message'=>$message,'failed_at'=>now()]);
            if ($order->payment_status === Order::PAYMENT_PENDING) $order->update(['payment_status'=>Order::PAYMENT_FAILED]);
        });
    }
}
