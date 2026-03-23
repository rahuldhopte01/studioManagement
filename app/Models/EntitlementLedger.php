<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EntitlementLedger extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'plan_id',
        'top_up_product_id',
        'tenant_subscription_id',
        'subscription_transaction_id',
        'invoice_id',
        'event_type',
        'seat_delta',
        'storage_delta_bytes',
        'expires_at',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'expires_at' => 'datetime',
    ];
}
