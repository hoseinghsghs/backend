<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    protected $table = 'inventory';

    protected $fillable = ['warehouse_id', 'product_variant_id', 'quantity', 'reserved_quantity', 'quarantined_quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'reserved_quantity' => 'integer', 'quarantined_quantity' => 'integer'];
    }

    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function productVariant(): BelongsTo { return $this->belongsTo(ProductVariant::class); }

    public function getAvailableQuantityAttribute(): int
    {
        return $this->quantity - $this->reserved_quantity - $this->quarantined_quantity;
    }
}
