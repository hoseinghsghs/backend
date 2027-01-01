<?php

namespace App\Models;

use App\HasStatus;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasStatus;
    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'stock',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
