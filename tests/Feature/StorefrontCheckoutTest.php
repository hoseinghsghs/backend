<?php
namespace Tests\Feature;
use App\Models\CustomerAddress;use App\Models\Inventory;use App\Models\Order;use App\Models\Product;use App\Models\ProductVariant;use App\Models\User;use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;use Livewire\Livewire;use App\Livewire\Storefront\Checkout;use Tests\TestCase;
class StorefrontCheckoutTest extends TestCase {
 use RefreshDatabase;
 private function setupCustomerCart():array{
  $user=User::factory()->create();$address=CustomerAddress::create(['user_id'=>$user->id,'title'=>'خانه','recipient_name'=>'مشتری','phone'=>'09120000000','province'=>'اصفهان','city'=>'اصفهان','address_line'=>'خیابان نمونه','is_default'=>true]);
  $product=Product::create(['name'=>'محصول تست','slug'=>'checkout-test-product','price'=>500000,'stock'=>4,'is_active'=>true]);
  $variant=ProductVariant::create(['product_id'=>$product->id,'name'=>'مدل یک','sku'=>'CHECKOUT-TEST-1','price'=>500000,'is_active'=>true]);
  $warehouse=Warehouse::where('code','MAIN')->firstOrFail();Inventory::create(['warehouse_id'=>$warehouse->id,'product_variant_id'=>$variant->id,'quantity'=>4,'reserved_quantity'=>0,'quarantined_quantity'=>0]);
  return [$user,$address,$variant];
 }
 public function test_guest_is_sent_to_otp_login_before_checkout():void{$this->get('/checkout')->assertRedirect(route('login'));}
 public function test_customer_can_place_order_from_session_cart_and_is_sent_to_payment_step():void{
  [$user,$address,$variant]=$this->setupCustomerCart();session()->put('store_cart',[(string)$variant->id=>2]);
  Livewire::actingAs($user)->test(Checkout::class)->set('addressId',(string)$address->id)->call('placeOrder')->assertRedirect(route('store.checkout.complete',1));
  $this->assertDatabaseHas('orders',['user_id'=>$user->id,'status'=>Order::STATUS_PENDING_PAYMENT,'total'=>1000000]);
  $this->assertDatabaseHas('inventory',['product_variant_id'=>$variant->id,'reserved_quantity'=>2]);
  $this->assertSame([],session('store_cart',[]));
 }

    public function test_checkout_retry_reuses_idempotency_key_for_same_cart(): void
    {
        [$user, $address, $variant] = $this->setupCustomerCart();
        session()->put('store_cart', [(string) $variant->id => 2]);

        Livewire::actingAs($user)->test(Checkout::class);
        $firstKey = session('checkout_idempotency.key');

        Livewire::actingAs($user)->test(Checkout::class);
        $secondKey = session('checkout_idempotency.key');

        $this->assertNotEmpty($firstKey);
        $this->assertSame($firstKey, $secondKey);
    }

    public function test_checkout_cart_change_generates_a_new_idempotency_key(): void
    {
        [$user, $address, $variant] = $this->setupCustomerCart();
        session()->put('store_cart', [(string) $variant->id => 1]);

        Livewire::actingAs($user)->test(Checkout::class);
        $firstKey = session('checkout_idempotency.key');

        session()->put('store_cart', [(string) $variant->id => 3]);
        Livewire::actingAs($user)->test(Checkout::class);
        $secondKey = session('checkout_idempotency.key');

        $this->assertNotSame($firstKey, $secondKey);
    }

    public function test_checkout_summary_displays_server_configured_shipping_fee(): void
    {
        config()->set('checkout.shipping_fee', 25000);
        [$user, $address, $variant] = $this->setupCustomerCart();
        session()->put('store_cart', [(string) $variant->id => 2]);

        Livewire::actingAs($user)->test(Checkout::class)
            ->assertSee('25,000 تومان')
            ->assertSee('1,025,000 تومان');
    }

}
