<?php
namespace Tests\Feature;
use App\Exceptions\SmsDeliveryException;use App\Services\Sms\FarazSmsGateway;use Illuminate\Support\Facades\Http;use Tests\TestCase;
class FarazSmsGatewayTest extends TestCase {
 public function test_it_sends_otp_using_documented_faraz_pattern_endpoint():void{
  config(['services.farazsms.api_key'=>'test-secret','services.farazsms.line_number'=>'90008361','services.farazsms.otp_pattern_code'=>'PATTERN123','services.farazsms.otp_variable'=>'code']);
  Http::fake(['api.iranpayamak.com/*'=>Http::response(['status'=>'success','data'=>0,'messages'=>'ok'],201)]);
  app(FarazSmsGateway::class)->sendOtp('09120000000','123456');
  Http::assertSent(fn($request)=>$request->url()==='https://api.iranpayamak.com/ws/v1/sms/pattern'
   &&$request->hasHeader('Api-Key','test-secret')&&$request['code']==='PATTERN123'
   &&$request['recipient']==='09120000000'&&$request['line_number']==='90008361'
   &&$request['attributes']['code']==='123456'&&$request['number_format']==='english');
 }
 public function test_provider_rejection_raises_delivery_exception():void{
  config(['services.farazsms.api_key'=>'key','services.farazsms.line_number'=>'90008361','services.farazsms.otp_pattern_code'=>'PATTERN']);
  Http::fake(['api.iranpayamak.com/*'=>Http::response(['status'=>'error'],422)]);
  $this->expectException(SmsDeliveryException::class);app(FarazSmsGateway::class)->sendOtp('09120000000','123456');
 }
}
