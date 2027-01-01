<?php
namespace App\Http\Controllers\Api;
use App\Exceptions\SmsDeliveryException;
use App\Http\Controllers\Controller;
use App\Services\Auth\OtpService;
use Illuminate\Http\Request;
class OtpController extends Controller {
    public function requestCode(Request $request,OtpService $otp) {
        $data=$request->validate(['phone'=>['required','string','max:25']]);
        try { $otp->requestCode($data['phone'],$request->ip()); }
        catch(SmsDeliveryException $e){ report($e); return response()->json(['message'=>'ارسال کد تأیید در حال حاضر ممکن نیست.'],503); }
        return response()->json(['message'=>'اگر شماره موبایل معتبر باشد، کد تأیید برای آن ارسال می‌شود.','expires_in'=>120,'resend_after'=>60]);
    }
    public function verify(Request $request,OtpService $otp) {
        $data=$request->validate(['phone'=>['required','string','max:25'],'code'=>['required','digits:6']]);
        $user=$otp->verify($data['phone'],$data['code']);
        return response()->json(['message'=>'ورود با موفقیت انجام شد.','data'=>['user'=>$user,'token'=>$user->createToken('flutter-customer')->plainTextToken]]);
    }
}
