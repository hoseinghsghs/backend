<?php
namespace App\Http\Controllers;
use App\Contracts\Payments\MellatGateway;use App\Exceptions\GatewayUnavailableException;use App\Services\Payments\MellatPaymentService;use Illuminate\Http\Request;use Illuminate\Support\Str;
class StorefrontPaymentController extends Controller {
    public function start(Request $request,int $orderId,MellatPaymentService $payments,MellatGateway $gateway){
        $order=$request->user()->orders()->whereKey($orderId)->firstOrFail();
        try{$attempt=$payments->initiate($order,(string)Str::uuid());}
        catch(GatewayUnavailableException $e){report($e);return redirect()->route('store.checkout.complete',$order->id)->with('payment_error','در حال حاضر اتصال به درگاه برقرار نشد. کمی بعد دوباره تلاش کنید.');}
        return response()->view('payments.mellat-redirect',['startPayUrl'=>$gateway->startPayUrl(),'token'=>$attempt->gateway_token]);
    }
}
