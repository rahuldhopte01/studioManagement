<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Studio extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'location',
        'operating_hours',
        'is_active',
        'capacity',
        'staffing_limit',
        'live_operational_snapshot',
        'created_by',
        'tenant_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function contactDiaries()
    {
        return $this->belongsToMany(ContactDiary::class, 'contact_diary_studio')->withTimestamps();
    }

    public function noticeBoards()
    {
        return $this->belongsToMany(NoticeBoard::class, 'notice_board_studio')->withTimestamps();
    }
}
