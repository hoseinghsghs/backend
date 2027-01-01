<?php
namespace App\Services\Auth;
use App\Contracts\Sms\SmsGateway;use App\Exceptions\SmsDeliveryException;use App\Models\OtpChallenge;use App\Models\User;
use Illuminate\Support\Facades\DB;use Illuminate\Support\Facades\Hash;use Illuminate\Support\Facades\RateLimiter;use Illuminate\Support\Str;use Illuminate\Validation\ValidationException;
class OtpService {
 public function __construct(private readonly SmsGateway $sms){}
 public static function normalizePhone(string $phone):string{
  $phone=strtr(trim($phone),['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
  $phone=preg_replace('/[\s\-()]/u','',$phone)??$phone;
  if(str_starts_with($phone,'+98'))$phone='0'.substr($phone,3);elseif(str_starts_with($phone,'0098'))$phone='0'.substr($phone,4);elseif(str_starts_with($phone,'98')&&strlen($phone)===12)$phone='0'.substr($phone,2);
  return $phone;
 }
 public function requestCode(string $phone,?string $ip=null):void{
  $phone=self::normalizePhone($phone);if(!preg_match('/^09\d{9}$/',$phone))throw ValidationException::withMessages(['phone'=>'شماره موبایل معتبر وارد کنید.']);
  $pk='otp:send:phone:'.hash('sha256',$phone);$ik='otp:send:ip:'.hash('sha256',(string)($ip??'unknown'));
  if(RateLimiter::tooManyAttempts($pk,5)||RateLimiter::tooManyAttempts($ik,20))throw ValidationException::withMessages(['phone'=>'تعداد درخواست‌ها بیش از حد مجاز است. کمی بعد دوباره تلاش کنید.']);
  if(OtpChallenge::where('phone',$phone)->where('created_at','>=',now()->subSeconds(60))->exists())throw ValidationException::withMessages(['phone'=>'برای دریافت کد جدید، یک دقیقه صبر کنید.']);
  $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT);
  $challenge=OtpChallenge::create(['phone'=>$phone,'code_hash'=>Hash::make($code),'expires_at'=>now()->addMinutes(2),'attempts'=>0]);
  RateLimiter::hit($pk,3600);RateLimiter::hit($ik,3600);
  try{$this->sms->sendOtp($phone,$code);}catch(\Throwable $e){$challenge->update(['consumed_at'=>now()]);throw new SmsDeliveryException('ارسال کد تأیید انجام نشد. کمی بعد دوباره تلاش کنید.',previous:$e);}
 }
 public function verify(string $phone,string $code):User{
  $phone=self::normalizePhone($phone);if(!preg_match('/^09\d{9}$/',$phone)||!preg_match('/^\d{6}$/',$code))throw ValidationException::withMessages(['code'=>'شماره یا کد تأیید معتبر نیست.']);
  $result=DB::transaction(function()use($phone,$code){
   $challenge=OtpChallenge::where('phone',$phone)->whereNull('consumed_at')->latest('id')->lockForUpdate()->first();
   if(!$challenge||$challenge->expires_at->isPast()||$challenge->attempts>=5)return ['valid'=>false];
   if(!Hash::check($code,$challenge->code_hash)){$challenge->increment('attempts');return ['valid'=>false];}
   $challenge->update(['consumed_at'=>now()]);$user=User::where('phone',$phone)->lockForUpdate()->first();
   if($user&&!$user->isCustomer())return ['valid'=>false];
   if(!$user){$user=User::create(['name'=>$phone,'phone'=>$phone,'password'=>Str::random(64)]);$user->forceFill(['role'=>'customer','phone_verified_at'=>now()])->save();}
   else $user->forceFill(['phone_verified_at'=>now()])->save();
   return ['valid'=>true,'user'=>$user];
  });
  if(!($result['valid']??false))throw ValidationException::withMessages(['code'=>'کد تأیید اشتباه یا منقضی شده است.']);
  return $result['user'];
 }
}
