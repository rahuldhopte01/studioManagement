<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TenantSubscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'plan_id',
        'status',
        'base_seat_limit_snapshot',
        'base_storage_limit_bytes_snapshot',
        'seat_top_up_snapshot',
        'storage_top_up_bytes_snapshot',
        'seat_limit_snapshot',
        'storage_limit_bytes_snapshot',
        'billing_cycle',
        'provider',
        'provider_customer_id',
        'provider_subscription_id',
        'provider_status',
        'starts_at',
        'renews_at',
        'ends_at',
        'trial_conversion_at',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'renews_at' => 'datetime',
        'ends_at' => 'datetime',
        'trial_conversion_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
}
