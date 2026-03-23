<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Priority extends Model
{
    use HasFactory;
    protected $fillable = [
        'tenant_id',
        'name',
        'color',
        'created_by',
        'studio_id',
    ];

    public function getAllTickets()
    {
        return $this->hasMany(Ticket::class, 'priority', 'id');
    }

    public function studio()
    {
        return $this->belongsTo(Studio::class);
    }
}
