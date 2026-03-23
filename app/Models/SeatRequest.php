<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeatRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'studio_admin_user_id',
        'requested_by_user_id',
        'reviewed_by_user_id',
        'requested_employee_seats',
        'status',
        'reason',
        'review_notes',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function studioAdmin()
    {
        return $this->belongsTo(User::class, 'studio_admin_user_id');
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }
}
