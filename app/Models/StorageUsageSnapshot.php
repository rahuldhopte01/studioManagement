<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StorageUsageSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'used_bytes',
        'purchased_bytes_cache',
        'remaining_bytes_cache',
        'synced_at',
    ];

    protected $casts = [
        'synced_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
