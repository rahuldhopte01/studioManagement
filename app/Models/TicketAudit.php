<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TicketAudit extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'studio_id',
        'action',
        'performed_by',
        'old_value',
        'new_value',
        'note',
    ];

    protected $casts = [
        'old_value' => 'array',
        'new_value' => 'array',
    ];

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    public function studio()
    {
        return $this->belongsTo(Studio::class);
    }

    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
