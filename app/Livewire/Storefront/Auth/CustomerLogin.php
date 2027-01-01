<?php
namespace App\Livewire\Storefront\Auth;
use App\Exceptions\SmsDeliveryException;use App\Services\Auth\OtpService;use Illuminate\Support\Facades\Auth;use Livewire\Attributes\Layout;use Livewire\Component;
#[Layout('components.layouts.storefront')]
class CustomerLogin extends Component {
    public string $phone='';public string $code='';public string $step='phone';
    public function requestCode(OtpService $otp):void{
        $this->validate(['phone'=>['required','string','max:25']]);
        try{$otp->requestCode($this->phone,request()->ip());$this->phone=OtpService::normalizePhone($this->phone);$this->step='code';$this->resetValidation();}
        catch(SmsDeliveryException $e){report($e);$this->addError('phone','ارسال پیامک در حال حاضر ممکن نیست. کمی بعد تلاش کنید.');}
    }
    public function verifyCode(OtpService $otp):mixed{
        $this->validate(['phone'=>['required','string','max:25'],'code'=>['required','digits:6']]);
        $user=$otp->verify($this->phone,$this->code);Auth::login($user);session()->regenerate();
        return $this->redirect(session()->pull('url.intended',route('store.checkout')));
    }
    public function changePhone():void{$this->code='';$this->step='phone';$this->resetValidation();}
    public function render(){return view('livewire.storefront.auth.customer-login');}
}
