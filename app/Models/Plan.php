<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'seat_limit',
        'storage_limit_bytes',
        'trial_days',
        'monthly_price',
        'stripe_price_id',
        'stripe_product_id',
        'display_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'trial_days' => 'integer',
        'monthly_price' => 'decimal:2',
    ];

    public function subscriptions()
    {
        return $this->hasMany(TenantSubscription::class);
    }
}
