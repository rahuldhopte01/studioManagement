<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'plan_id',
        'subscription_request_id',
        'invoice_id',
        'top_up_product_id',
        'quantity',
        'provider',
        'provider_payment_id',
        'provider_checkout_id',
        'transaction_type',
        'status',
        'currency',
        'amount',
        'payload',
        'notes',
        'paid_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'paid_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function subscriptionRequest()
    {
        return $this->belongsTo(SubscriptionRequest::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function topUpProduct()
    {
        return $this->belongsTo(TopUpProduct::class);
    }
}
