<?php
namespace Tests\Feature;
use App\Contracts\Payments\MellatGateway;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class FakeMellatGateway implements MellatGateway {
    public array $requests=[]; public array $verifications=[]; public array $settlements=[];
    public string $verifyResponse='0'; public string $settleResponse='0'; public string $token='FAKE-MELLAT-TOKEN';
    public function requestPayment(int $amountInRials,int $orderId,string $callbackUrl): string {
        $this->requests[]=compact('amountInRials','orderId','callbackUrl'); return $this->token;
    }
    public function verifyPayment(int $orderId,int $saleOrderId,int $saleReferenceId): string {
        $this->verifications[]=compact('orderId','saleOrderId','saleReferenceId'); return $this->verifyResponse;
    }
    public function settlePayment(int $orderId,int $saleOrderId,int $saleReferenceId): string {
        $this->settlements[]=compact('orderId','saleOrderId','saleReferenceId'); return $this->settleResponse;
    }
    public function startPayUrl(): string { return 'https://gateway.example.test/startpay'; }
}
class MellatPaymentApiTest extends TestCase {
    use RefreshDatabase;
    private FakeMellatGateway $gateway;
    protected function setUp(): void {
        parent::setUp(); $this->gateway=new FakeMellatGateway();
        $this->app->instance(MellatGateway::class,$this->gateway);
    }
    private function orderFor(User $user,int $total=250000): Order {
        $address=CustomerAddress::create([
            'user_id'=>$user->id,'recipient_name'=>'مشتری آزمایشی','phone'=>'09120000000',
            'province'=>'اصفهان','city'=>'اصفهان','address_line'=>'خیابان نمونه',
            'postal_code'=>'1234567890','is_default'=>true,
        ]);
        return Order::create([
            'user_id'=>$user->id,'order_number'=>'ORD-'.uniqid(),
            'status'=>Order::STATUS_PENDING_PAYMENT,'payment_status'=>Order::PAYMENT_UNPAID,
            'subtotal'=>$total,'discount_total'=>0,'shipping_fee'=>0,'total'=>$total,'currency'=>'IRT',
            'recipient_name'=>$address->recipient_name,'recipient_phone'=>$address->phone,
            'province'=>$address->province,'city'=>$address->city,'address_line'=>$address->address_line,
            'postal_code'=>$address->postal_code,'placed_at'=>now(),
        ]);
    }
    private function startPayment(User $user,Order $order,string $key='payment-idem-001') {
        return $this->actingAs($user,'sanctum')->withHeader('Idempotency-Key',$key)
            ->post("/api/orders/{$order->id}/payment");
    }
    private function callbackPayload(PaymentAttempt $attempt,array $overrides=[]): array {
        return array_merge([
            'RefId'=>$attempt->gateway_token,'ResCode'=>'0',
            'SaleOrderId'=>(string)$attempt->merchant_order_id,'SaleReferenceId'=>'987654321',
            'FinalAmount'=>(string)$attempt->amount_rial,
        ],$overrides);
    }
    public function test_customer_can_start_payment_and_toman_is_converted_to_rial(): void {
        $user=User::factory()->create(); $order=$this->orderFor($user,250000);
        $this->startPayment($user,$order)->assertOk()->assertSee('https://gateway.example.test/startpay')->assertSee('FAKE-MELLAT-TOKEN');
        $attempt=PaymentAttempt::firstOrFail();
        $this->assertSame(250000,$attempt->amount_toman); $this->assertSame(2500000,$attempt->amount_rial);
        $this->assertSame($attempt->id,$attempt->merchant_order_id);
        $this->assertSame(2500000,$this->gateway->requests[0]['amountInRials']);
        $this->assertSame(Order::PAYMENT_PENDING,$order->fresh()->payment_status);
    }
    public function test_verified_and_settled_callback_marks_order_paid(): void {
        $user=User::factory()->create(); $order=$this->orderFor($user);
        $this->startPayment($user,$order)->assertOk(); $attempt=PaymentAttempt::firstOrFail();
        $this->postJson('/api/payments/mellat/callback',$this->callbackPayload($attempt))->assertOk()->assertJsonPath('status','settled');
        $this->assertCount(1,$this->gateway->verifications); $this->assertCount(1,$this->gateway->settlements);
        $this->assertSame(PaymentAttempt::STATUS_SETTLED,$attempt->fresh()->status);
        $this->assertSame(Order::PAYMENT_PAID,$order->fresh()->payment_status);
        $this->assertSame(Order::STATUS_PAID,$order->fresh()->status);
    }
    public function test_wrong_callback_token_cannot_mark_order_paid(): void {
        $user=User::factory()->create(); $order=$this->orderFor($user);
        $this->startPayment($user,$order)->assertOk(); $attempt=PaymentAttempt::firstOrFail();
        $this->postJson('/api/payments/mellat/callback',$this->callbackPayload($attempt,['RefId'=>'FORGED']))->assertUnprocessable();
        $this->assertSame(Order::PAYMENT_PENDING,$order->fresh()->payment_status);
        $this->assertSame(PaymentAttempt::STATUS_REDIRECT_READY,$attempt->fresh()->status);
        $this->assertCount(0,$this->gateway->verifications);
    }
    public function test_callback_with_mismatched_amount_is_rejected(): void {
        $user=User::factory()->create(); $order=$this->orderFor($user);
        $this->startPayment($user,$order)->assertOk(); $attempt=PaymentAttempt::firstOrFail();
        $this->postJson('/api/payments/mellat/callback',$this->callbackPayload($attempt,['FinalAmount'=>'1']))->assertUnprocessable();
        $this->assertSame(Order::PAYMENT_PENDING,$order->fresh()->payment_status);
    }
    public function test_unsuccessful_bank_callback_marks_attempt_failed(): void {
        $user=User::factory()->create(); $order=$this->orderFor($user);
        $this->startPayment($user,$order)->assertOk(); $attempt=PaymentAttempt::firstOrFail();
        $this->postJson('/api/payments/mellat/callback',$this->callbackPayload($attempt,['ResCode'=>'17']))
            ->assertOk()->assertJsonPath('status','failed');
        $this->assertSame(PaymentAttempt::STATUS_FAILED,$attempt->fresh()->status);
        $this->assertSame(Order::PAYMENT_FAILED,$order->fresh()->payment_status);
        $this->assertCount(0,$this->gateway->verifications);
    }
    public function test_settlement_failure_does_not_mark_order_paid_and_can_be_retried(): void {
        $user=User::factory()->create(); $order=$this->orderFor($user);
        $this->startPayment($user,$order)->assertOk(); $attempt=PaymentAttempt::firstOrFail();
        $this->gateway->settleResponse='17';
        $this->postJson('/api/payments/mellat/callback',$this->callbackPayload($attempt))->assertAccepted()->assertJsonPath('status','settlement_pending');
        $this->assertSame(PaymentAttempt::STATUS_VERIFIED,$attempt->fresh()->status);
        $this->assertSame(Order::PAYMENT_PENDING,$order->fresh()->payment_status);
        $this->gateway->settleResponse='0';
        $this->postJson('/api/payments/mellat/callback',$this->callbackPayload($attempt))->assertOk()->assertJsonPath('status','settled');
        $this->assertSame(Order::PAYMENT_PAID,$order->fresh()->payment_status);
        $this->assertCount(1,$this->gateway->verifications); $this->assertCount(2,$this->gateway->settlements);
    }
    public function test_customer_cannot_pay_another_customers_order(): void {
        $owner=User::factory()->create(); $other=User::factory()->create(); $order=$this->orderFor($owner);
        $this->startPayment($other,$order)->assertNotFound(); $this->assertDatabaseCount('payment_attempts',0);
    }
    public function test_same_idempotency_key_does_not_create_duplicate_attempt(): void {
        $user=User::factory()->create(); $order=$this->orderFor($user);
        $this->startPayment($user,$order,'same-payment-key')->assertOk();
        $this->startPayment($user,$order,'same-payment-key')->assertOk();
        $this->assertDatabaseCount('payment_attempts',1); $this->assertCount(1,$this->gateway->requests);
    }
    public function test_customer_cannot_read_another_customers_payment_status(): void {
        $owner=User::factory()->create(); $other=User::factory()->create(); $order=$this->orderFor($owner);
        $this->actingAs($other,'sanctum')->getJson("/api/orders/{$order->id}/payment-status")->assertNotFound();
    }

    public function test_failed_callback_can_omit_sale_reference_id(): void {
        $user=User::factory()->create(); $order=$this->orderFor($user);
        $this->startPayment($user,$order)->assertOk(); $attempt=PaymentAttempt::firstOrFail();
        $payload=$this->callbackPayload($attempt,['ResCode'=>'17']);
        unset($payload['SaleReferenceId']);
        $this->postJson('/api/payments/mellat/callback',$payload)->assertOk()->assertJsonPath('status','failed');
        $this->assertSame(PaymentAttempt::STATUS_FAILED,$attempt->fresh()->status);
    }
    public function test_customer_cannot_cancel_order_while_payment_is_verified_but_not_settled(): void {
        $user=User::factory()->create(); $order=$this->orderFor($user);
        PaymentAttempt::create([
            'order_id'=>$order->id,'gateway'=>PaymentAttempt::GATEWAY_MELLAT,
            'status'=>PaymentAttempt::STATUS_VERIFIED,'amount_toman'=>$order->total,
            'amount_rial'=>$order->total*10,'merchant_order_id'=>987654,
            'gateway_token'=>'verified-token','idempotency_key'=>'verified-key',
        ]);
        $this->actingAs($user,'sanctum')->postJson("/api/orders/{$order->id}/cancel")->assertUnprocessable();
        $this->assertSame(Order::STATUS_PENDING_PAYMENT,$order->fresh()->status);
    }


    public function test_new_payment_attempt_is_rejected_after_stock_reservation_expires(): void {
        $user = User::factory()->create();
        $order = $this->orderFor($user);
        $order->update(['reservation_expires_at' => now()->subMinute()]);

        $this->startPayment($user, $order, 'expired-payment-key')
            ->assertStatus(409);

        $this->assertDatabaseCount('payment_attempts', 0);
        $this->assertCount(0, $this->gateway->requests);
    }

}
