<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TopUpProduct extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'seat_quantity',
        'storage_bytes',
        'price',
        'currency',
        'stripe_price_id',
        'stripe_product_id',
        'display_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'decimal:2',
    ];
}
