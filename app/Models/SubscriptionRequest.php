<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'requested_by_user_id',
        'current_plan_id',
        'requested_plan_id',
        'seat_request_id',
        'request_type',
        'top_up_product_id',
        'requested_quantity',
        'status',
        'provider',
        'provider_checkout_id',
        'invoice_id',
        'notes',
        'meta',
        'completed_at',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'meta' => 'array',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function currentPlan()
    {
        return $this->belongsTo(Plan::class, 'current_plan_id');
    }

    public function requestedPlan()
    {
        return $this->belongsTo(Plan::class, 'requested_plan_id');
    }

    public function seatRequest()
    {
        return $this->belongsTo(SeatRequest::class, 'seat_request_id');
    }

    public function topUpProduct()
    {
        return $this->belongsTo(TopUpProduct::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
