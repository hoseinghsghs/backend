<?php
namespace App\Services\Payments;
use App\Contracts\Payments\MellatGateway;
use RuntimeException;
use Throwable;
class MellatSoapGateway implements MellatGateway {
    public function requestPayment(int $amountInRials, int $orderId, string $callbackUrl): string {
        $raw = $this->call('bpPayRequest', [
            'terminalId'=>(int) config('services.mellat.terminal_id'),
            'userName'=>(string) config('services.mellat.username'),
            'userPassword'=>(string) config('services.mellat.password'),
            'orderId'=>$orderId,
            'amount'=>$amountInRials,
            'localDate'=>now()->format('Ymd'),
            'localTime'=>now()->format('His'),
            'additionalData'=>'',
            'callBackUrl'=>$callbackUrl,
            'payerId'=>0,
        ]);
        $parts = array_map('trim', explode(',', $raw, 2));
        if (($parts[0] ?? null) !== '0' || empty($parts[1])) {
            throw new RuntimeException('درخواست پرداخت توسط درگاه ملت پذیرفته نشد. کد پاسخ: '.($parts[0] ?? 'نامشخص'));
        }
        return $parts[1];
    }
    public function verifyPayment(int $orderId, int $saleOrderId, int $saleReferenceId): string {
        return $this->call('bpVerifyRequest', [
            'terminalId'=>(int) config('services.mellat.terminal_id'),
            'userName'=>(string) config('services.mellat.username'),
            'userPassword'=>(string) config('services.mellat.password'),
            'orderId'=>$orderId,'saleOrderId'=>$saleOrderId,'saleReferenceId'=>$saleReferenceId,
        ]);
    }
    public function settlePayment(int $orderId, int $saleOrderId, int $saleReferenceId): string {
        return $this->call('bpSettleRequest', [
            'terminalId'=>(int) config('services.mellat.terminal_id'),
            'userName'=>(string) config('services.mellat.username'),
            'userPassword'=>(string) config('services.mellat.password'),
            'orderId'=>$orderId,'saleOrderId'=>$saleOrderId,'saleReferenceId'=>$saleReferenceId,
        ]);
    }
    public function startPayUrl(): string { return (string) config('services.mellat.startpay_url'); }
    private function call(string $method, array $parameters): string {
        if (!class_exists(\SoapClient::class)) {
            throw new RuntimeException('افزونه SOAP در PHP فعال نیست.');
        }
        $wsdl = (string) config('services.mellat.wsdl');
        if ($wsdl === '') throw new RuntimeException('آدرس WSDL درگاه ملت تنظیم نشده است.');
        try {
            $client = new \SoapClient($wsdl, [
                'encoding'=>'UTF-8','connection_timeout'=>20,'exceptions'=>true,
                'trace'=>false,'cache_wsdl'=>WSDL_CACHE_BOTH,
            ]);
            $response = $client->__soapCall($method, [$parameters]);
            if (is_object($response)) {
                $values = get_object_vars($response);
                $response = $values['return'] ?? reset($values);
            }
            if (!is_scalar($response)) throw new RuntimeException('پاسخ نامعتبر از درگاه ملت دریافت شد.');
            return trim((string) $response);
        } catch (Throwable $exception) {
            report($exception);
            throw new RuntimeException('ارتباط با درگاه پرداخت ملت برقرار نشد.', previous: $exception);
        }
    }
}
