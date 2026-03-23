<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('plans')
            ->where(function ($query) {
                $query->whereNull('trial_days')
                    ->orWhere('trial_days', 14);
            })
            ->update(['trial_days' => 7]);
    }

    public function down(): void
    {
        DB::table('plans')
            ->where('trial_days', 7)
            ->update(['trial_days' => 14]);
    }
};
