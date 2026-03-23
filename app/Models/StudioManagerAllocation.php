<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudioManagerAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'studio_admin_user_id',
        'employee_limit',
        'allocated_by_user_id',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function studioAdmin()
    {
        return $this->belongsTo(User::class, 'studio_admin_user_id');
    }

    public function allocatedBy()
    {
        return $this->belongsTo(User::class, 'allocated_by_user_id');
    }
}
