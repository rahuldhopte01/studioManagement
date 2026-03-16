<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('roles')) {
            DB::table('roles')->where('name', 'admin')->update(['name' => 'super_admin']);
            DB::table('roles')->where('name', 'agent')->update(['name' => 'studio_admin']);
            DB::table('roles')->where('name', 'customer')->update(['name' => 'employee']);
        }

        if (Schema::hasTable('users')) {
            DB::table('users')->where('type', 'admin')->update(['type' => 'super_admin']);
            DB::table('users')->where('type', 'agent')->update(['type' => 'studio_admin']);
            DB::table('users')->where('type', 'customer')->update(['type' => 'employee']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('roles')) {
            DB::table('roles')->where('name', 'super_admin')->update(['name' => 'admin']);
            DB::table('roles')->where('name', 'studio_admin')->update(['name' => 'agent']);
            DB::table('roles')->where('name', 'employee')->update(['name' => 'customer']);
        }

        if (Schema::hasTable('users')) {
            DB::table('users')->where('type', 'super_admin')->update(['type' => 'admin']);
            DB::table('users')->where('type', 'studio_admin')->update(['type' => 'agent']);
            DB::table('users')->where('type', 'employee')->update(['type' => 'customer']);
        }
    }
};
