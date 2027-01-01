<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderReturn extends Model
{
    public const STATUS_REQUESTED = 'requested';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_RECEIVED = 'received';
    public const REFUND_NOT_STARTED = 'not_started';
    public const REFUND_PENDING = 'pending';
    public const REFUND_REFUNDED = 'refunded';

    protected $fillable = [
        'order_id', 'user_id', 'status', 'refund_status', 'refund_amount', 'refund_reference',
        'reason', 'admin_note', 'reviewed_at', 'received_at', 'refunded_at',
    ];

    protected function casts(): array
    {
        return [
            'refund_amount' => 'integer', 'reviewed_at' => 'datetime',
            'received_at' => 'datetime', 'refunded_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function items(): HasMany { return $this->hasMany(OrderReturnItem::class); }
}
