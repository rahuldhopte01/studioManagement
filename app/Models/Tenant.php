<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'status',
        'lifecycle_status',
        'owner_user_id',
        'trial_starts_at',
        'trial_ends_at',
        'activated_at',
        'first_paid_at',
        'suspended_at',
        'cancelled_at',
        'owner_created_at',
        'first_studio_created_at',
        'first_studio_manager_created_at',
        'first_seat_allocation_completed_at',
        'first_payment_completed_at',
    ];

    protected $casts = [
        'trial_starts_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'activated_at' => 'datetime',
        'first_paid_at' => 'datetime',
        'suspended_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'owner_created_at' => 'datetime',
        'first_studio_created_at' => 'datetime',
        'first_studio_manager_created_at' => 'datetime',
        'first_seat_allocation_completed_at' => 'datetime',
        'first_payment_completed_at' => 'datetime',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function studios()
    {
        return $this->hasMany(Studio::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(TenantSubscription::class);
    }

    public function activeSubscription()
    {
        return $this->hasOne(TenantSubscription::class)->where('status', 'active')->latestOfMany();
    }

    public function seatRequests()
    {
        return $this->hasMany(SeatRequest::class);
    }

    public function subscriptionTransactions()
    {
        return $this->hasMany(SubscriptionTransaction::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function topUpPurchases()
    {
        return $this->hasMany(SubscriptionTransaction::class)->where('transaction_type', 'top_up');
    }

    public function storageUsageSnapshot()
    {
        return $this->hasOne(StorageUsageSnapshot::class)->latestOfMany();
    }
}
