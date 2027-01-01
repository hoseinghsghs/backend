<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PaymentAttempt extends Model {
    public const GATEWAY_MELLAT = 'mellat';
    public const STATUS_REQUESTING = 'requesting';
    public const STATUS_REDIRECT_READY = 'redirect_ready';
    public const STATUS_CALLBACK_RECEIVED = 'callback_received';
    public const STATUS_VERIFYING = 'verifying';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_SETTLING = 'settling';
    public const STATUS_SETTLED = 'settled';
    public const STATUS_FAILED = 'failed';
    protected $fillable = [
        'order_id','gateway','status','amount_toman','amount_rial','merchant_order_id',
        'gateway_token','sale_order_id','sale_reference_id','response_code','gateway_message',
        'callback_payload','idempotency_key','requested_at','verified_at','settled_at','failed_at',
    ];
    protected function casts(): array {
        return [
            'amount_toman'=>'integer','amount_rial'=>'integer','merchant_order_id'=>'integer',
            'sale_order_id'=>'integer','gateway_token'=>'encrypted','callback_payload'=>'array','requested_at'=>'datetime',
            'verified_at'=>'datetime','settled_at'=>'datetime','failed_at'=>'datetime',
        ];
    }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
