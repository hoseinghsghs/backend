<?php
namespace Tests\Feature;
use App\Contracts\Sms\SmsGateway;use App\Models\OtpChallenge;use App\Models\User;use App\Livewire\Storefront\Auth\CustomerLogin;
use Illuminate\Foundation\Testing\RefreshDatabase;use Livewire\Livewire;use Mockery;use Tests\TestCase;
class CustomerOtpApiTest extends TestCase {
 use RefreshDatabase;
 public function test_requesting_otp_does_not_create_account_before_verification():void{
  $sms=Mockery::mock(SmsGateway::class);$sms->shouldReceive('sendOtp')->once()->with('09120000000',Mockery::type('string'))->andReturnNull();$this->app->instance(SmsGateway::class,$sms);
  $this->postJson('/api/auth/otp/request',['phone'=>'+989120000000'])->assertOk()->assertJsonPath('expires_in',120);
  $challenge=OtpChallenge::where('phone','09120000000')->firstOrFail();$this->assertNotEmpty($challenge->code_hash);$this->assertSame(0,$challenge->attempts);$this->assertSame(0,User::count());
 }
 public function test_verified_otp_creates_customer_and_returns_sanctum_token_once():void{
  $captured=null;$sms=Mockery::mock(SmsGateway::class);$sms->shouldReceive('sendOtp')->once()->andReturnUsing(function($phone,$code)use(&$captured){$captured=$code;});$this->app->instance(SmsGateway::class,$sms);
  $this->postJson('/api/auth/otp/request',['phone'=>'09121112222'])->assertOk();$this->assertSame(0,User::count());
  $this->postJson('/api/auth/otp/verify',['phone'=>'09121112222','code'=>$captured])->assertOk()->assertJsonStructure(['data'=>['user'=>['id','phone'],'token']]);
  $user=User::where('phone','09121112222')->firstOrFail();$this->assertSame('customer',$user->role);$this->assertNotNull($user->phone_verified_at);
  $this->postJson('/api/auth/otp/verify',['phone'=>'09121112222','code'=>$captured])->assertUnprocessable();
 }
 public function test_wrong_code_increments_attempt_count():void{
  $sms=Mockery::mock(SmsGateway::class);$sms->shouldReceive('sendOtp')->once()->andReturnNull();$this->app->instance(SmsGateway::class,$sms);
  $this->postJson('/api/auth/otp/request',['phone'=>'09123334444'])->assertOk();$challenge=OtpChallenge::where('phone','09123334444')->firstOrFail();
  $this->postJson('/api/auth/otp/verify',['phone'=>'09123334444','code'=>'111111'])->assertUnprocessable();$this->assertSame(1,$challenge->fresh()->attempts);
 }
 public function test_web_customer_login_uses_same_otp_service():void{
  $captured=null;$sms=Mockery::mock(SmsGateway::class);$sms->shouldReceive('sendOtp')->once()->andReturnUsing(function($phone,$code)use(&$captured){$captured=$code;});$this->app->instance(SmsGateway::class,$sms);
  $test=Livewire::test(CustomerLogin::class)->set('phone','09124445555')->call('requestCode')->assertSet('step','code');
  $test->set('code',$captured)->call('verifyCode')->assertRedirect(route('store.checkout'));
  $this->assertAuthenticated();$this->assertSame('09124445555',auth()->user()->phone);
 }
}
