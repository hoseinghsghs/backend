<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;use App\Services\Orders\CheckoutService;use Illuminate\Http\Request;use Illuminate\Validation\ValidationException;
class CheckoutController extends Controller {
    public function store(Request $request,CheckoutService $checkout){
        $data=$request->validate(['address_id'=>['required','integer'],'items'=>['required','array','min:1','max:100'],
            'items.*.variant_id'=>['required','integer','distinct'],'items.*.quantity'=>['required','integer','min:1','max:100'],
            'customer_note'=>['nullable','string','max:1000']]);
        $key=trim((string)$request->header('Idempotency-Key'));
        if($key===''||strlen($key)>100)throw ValidationException::withMessages(['idempotency_key'=>'هدر Idempotency-Key الزامی و حداکثر ۱۰۰ کاراکتر است.']);
        $result=$checkout->createOrder($request->user(),$data,$key);
        return response()->json(['data'=>$result['order']],$result['created']?201:200);
    }
}
