<?php
namespace App\Services\Sms;
use App\Contracts\Sms\SmsGateway;
use App\Exceptions\SmsDeliveryException;
use Illuminate\Support\Facades\Http;
class FarazSmsGateway implements SmsGateway {
    public function sendOtp(string $recipient, string $code): void {
        $apiKey=(string)config('services.farazsms.api_key');
        $line=(string)config('services.farazsms.line_number');
        $pattern=(string)config('services.farazsms.otp_pattern_code');
        $variable=(string)config('services.farazsms.otp_variable','code');
        if($apiKey===''||$line===''||$pattern==='') throw new SmsDeliveryException('تنظیمات پیامک کامل نیست.');
        try {
            $response=Http::acceptJson()->withHeaders(['Api-Key'=>$apiKey])->connectTimeout(5)->timeout(12)
                ->post('https://api.iranpayamak.com/ws/v1/sms/pattern',[
                    'code'=>$pattern,'attributes'=>[$variable=>$code],'recipient'=>$recipient,
                    'line_number'=>$line,'number_format'=>'english',
                ]);
        } catch (\Throwable $e) { throw new SmsDeliveryException('ارتباط با سرویس پیامک برقرار نشد.',previous:$e); }
        if(!$response->successful()||$response->json('status')!=='success') throw new SmsDeliveryException('سرویس پیامک درخواست را نپذیرفت.');
    }
}
