<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('studios')) {
            Schema::create('studios', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('location')->nullable();
                $table->text('operating_hours')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('capacity')->nullable();
                $table->unsignedInteger('staffing_limit')->nullable();
                $table->text('live_operational_snapshot')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!DB::table('studios')->exists()) {
            DB::table('studios')->insert([
                'name' => 'Default Studio',
                'location' => 'Primary Location',
                'operating_hours' => 'Mon-Sun: 06:00-22:00',
                'is_active' => 1,
                'capacity' => 0,
                'staffing_limit' => 0,
                'live_operational_snapshot' => 'Migrated from legacy platform',
                'created_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('studios');
    }
};
