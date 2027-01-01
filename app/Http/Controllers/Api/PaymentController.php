<?php
namespace App\Http\Controllers\Api;
use App\Contracts\Payments\MellatGateway;
use App\Exceptions\GatewayUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Services\Payments\MellatPaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
class PaymentController extends Controller {
    public function initiate(Request $request,int $orderId,MellatPaymentService $payments) {
        $key=trim((string)$request->header('Idempotency-Key'));
        if ($key==='' || strlen($key)>100) throw ValidationException::withMessages([
            'idempotency_key'=>'هدر Idempotency-Key الزامی و حداکثر ۱۰۰ کاراکتر است.',
        ]);
        $order=$request->user()->orders()->whereKey($orderId)->firstOrFail();
        try { $attempt=$payments->initiate($order,$key); }
        catch (GatewayUnavailableException $exception) {
            report($exception);
            return response()->json(['message'=>'امکان ایجاد درخواست پرداخت وجود ندارد.'],502);
        }
        return response()->view('payments.mellat-redirect',[
            'startPayUrl'=>app(MellatGateway::class)->startPayUrl(),
            'token'=>$attempt->gateway_token,
        ]);
    }
    public function callback(Request $request,MellatPaymentService $payments) {
        $data=$request->validate([
            'RefId'=>['required','string','max:120'],
            'ResCode'=>['required','string','max:30'],
            'SaleOrderId'=>['required','integer','min:1'],
            'SaleReferenceId'=>['nullable','required_if:ResCode,0','integer','min:1'],
            'FinalAmount'=>['nullable','integer','min:0'],
        ]);
        try { $result=$payments->handleCallback($data); }
        catch (GatewayUnavailableException $exception) {
            report($exception);
            if (! $request->expectsJson()) {
                $attempt = PaymentAttempt::query()->where('merchant_order_id', (int) $data['SaleOrderId'])->first();
                if ($attempt) return redirect()->route('store.checkout.complete', $attempt->order_id)
                    ->with('payment_error', 'نتیجه پرداخت هنوز قطعی نشده است؛ لطفاً وضعیت سفارش را دوباره بررسی کنید.');
            }
            return response()->json([
                'status'=>'verification_pending',
                'message'=>'نتیجه پرداخت هنوز قطعی نشده است. وضعیت سفارش را از فروشگاه پیگیری کنید.',
            ],503);
        }
        if (! $request->expectsJson()) {
            $attempt = PaymentAttempt::query()->where('merchant_order_id', (int) $data['SaleOrderId'])->first();
            if ($attempt) return redirect()->route('store.checkout.complete', $attempt->order_id)->with('payment_result', $result);
        }
        return response()->json([
            'status'=>$result,
            'message'=>match($result) {
                'settled'=>'پرداخت با موفقیت تأیید و تسویه شد.',
                'settlement_pending'=>'پرداخت تأیید شده اما تسویه نیازمند پیگیری است.',
                'failed'=>'پرداخت موفق نبود.',
                default=>'درخواست پرداخت در حال پردازش است.',
            },
        ],$result==='settlement_pending'?202:200);
    }
    public function status(Request $request,int $orderId) {
        $order=$request->user()->orders()->whereKey($orderId)->firstOrFail();
        $attempt=$order->paymentAttempts()->latest('id')->first();
        return response()->json(['data'=>[
            'order_id'=>$order->id,'order_status'=>$order->status,'payment_status'=>$order->payment_status,
            'latest_attempt'=>$attempt?[
                'id'=>$attempt->id,'gateway'=>$attempt->gateway,'status'=>$attempt->status,
                'amount_toman'=>$attempt->amount_toman,'response_code'=>$attempt->response_code,
                'created_at'=>$attempt->created_at,'settled_at'=>$attempt->settled_at,
            ]:null,
        ]]);
    }
}
