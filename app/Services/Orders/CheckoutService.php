<?php
namespace App\Services\Orders;
use App\Models\Inventory;use App\Models\InventoryMovement;use App\Models\Order;use App\Models\ProductVariant;use App\Models\User;
use Illuminate\Support\Facades\DB;use Illuminate\Support\Str;use Illuminate\Support\Facades\Validator;use Illuminate\Validation\ValidationException;
class CheckoutService {
 public function createOrder(User $user,array $data,string $key):array{
  Validator::make($data,['address_id'=>['required','integer'],'items'=>['required','array','min:1','max:100'],'items.*.variant_id'=>['required','integer','distinct'],'items.*.quantity'=>['required','integer','min:1','max:100'],'customer_note'=>['nullable','string','max:1000']])->validate();
  if($key===''||strlen($key)>100)throw ValidationException::withMessages(['idempotency_key'=>'کلید یکتای ثبت سفارش معتبر نیست.']);
  return DB::transaction(function()use($user,$data,$key){
   $lockedUser=User::whereKey($user->id)->lockForUpdate()->firstOrFail();$existing=Order::where('idempotency_key',$key)->first();
   if($existing){if($existing->user_id!==$lockedUser->id)abort(409,'این کلید درخواست قبلاً استفاده شده است.');return ['order'=>$existing->load('items'),'created'=>false];}
   $address=$lockedUser->addresses()->whereKey($data['address_id'])->firstOrFail();$subtotal=0;$prepared=[];
   foreach($data['items'] as $item){
    $variant=ProductVariant::with('product')->whereKey($item['variant_id'])->where('is_active',true)->whereHas('product',fn($q)=>$q->where('is_active',true))->lockForUpdate()->first();
    if(!$variant||!$variant->product||$variant->product->trashed())throw ValidationException::withMessages(['items'=>'یکی از تنوع‌های انتخاب‌شده دیگر قابل خرید نیست.']);
    $quantity=(int)$item['quantity'];$inventories=Inventory::where('product_variant_id',$variant->id)->whereHas('warehouse',fn($q)=>$q->where('is_active',true))->orderBy('warehouse_id')->lockForUpdate()->get();
    $available=$inventories->sum(fn(Inventory $i)=>$i->quantity-$i->reserved_quantity-$i->quarantined_quantity);
    if($available<$quantity)throw ValidationException::withMessages(['items'=>"موجودی تنوع «{$variant->name}» کافی نیست."]);
    if($variant->price>intdiv(PHP_INT_MAX,$quantity))throw ValidationException::withMessages(['items'=>'مبلغ یکی از اقلام از محدوده مجاز بیشتر است.']);
    $line=$variant->price*$quantity;if($subtotal>PHP_INT_MAX-$line)throw ValidationException::withMessages(['items'=>'مبلغ سفارش از محدوده مجاز بیشتر است.']);$subtotal+=$line;
    $prepared[]=['variant'=>$variant,'quantity'=>$quantity,'line_total'=>$line,'inventories'=>$inventories];
   }
   $order=Order::create(['user_id'=>$lockedUser->id,'order_number'=>'ORD-'.Str::upper((string)Str::ulid()),'status'=>Order::STATUS_PENDING_PAYMENT,'payment_status'=>Order::PAYMENT_UNPAID,
    'subtotal'=>$subtotal,'discount_total'=>0,'shipping_fee'=>0,'total'=>$subtotal,'currency'=>'IRT','recipient_name'=>$address->recipient_name,'recipient_phone'=>$address->phone,
    'province'=>$address->province,'city'=>$address->city,'address_line'=>$address->address_line,'postal_code'=>$address->postal_code,'customer_note'=>$data['customer_note']??null,'idempotency_key'=>$key,'placed_at'=>now(),
    'reservation_expires_at'=>now()->addMinutes(config('checkout.reservation_minutes',15))]);
   foreach($prepared as $row){$v=$row['variant'];$order->items()->create(['product_id'=>$v->product_id,'product_variant_id'=>$v->id,'product_name'=>$v->product->name,'variant_name'=>$v->name,'sku'=>$v->sku,'unit_price'=>$v->price,'quantity'=>$row['quantity'],'line_total'=>$row['line_total']]);
    $remaining=$row['quantity'];foreach($row['inventories'] as $inventory){if($remaining===0)break;$availableHere=$inventory->quantity-$inventory->reserved_quantity-$inventory->quarantined_quantity;$reserve=min($availableHere,$remaining);if($reserve<=0)continue;
     $inventory->increment('reserved_quantity',$reserve);InventoryMovement::create(['warehouse_id'=>$inventory->warehouse_id,'product_variant_id'=>$v->id,'type'=>'reservation','quantity'=>$reserve,'reference_type'=>Order::class,'reference_id'=>$order->id,'note'=>'رزرو موجودی برای سفارش '.$order->order_number]);$remaining-=$reserve;
    }
   }
   return ['order'=>$order->load('items'),'created'=>true];
  });
 }
}
