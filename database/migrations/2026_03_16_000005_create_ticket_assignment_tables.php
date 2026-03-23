<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ticket_manager_assignments')) {
            Schema::create('ticket_manager_assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ticket_id');
                $table->unsignedBigInteger('user_id');
                $table->boolean('is_primary')->default(false);
                $table->timestamps();

                $table->unique(['ticket_id', 'user_id']);
                $table->index(['ticket_id', 'is_primary']);
            });
        }

        if (!Schema::hasTable('ticket_employee_assignments')) {
            Schema::create('ticket_employee_assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ticket_id');
                $table->unsignedBigInteger('user_id');
                $table->timestamps();

                $table->unique(['ticket_id', 'user_id']);
            });
        }

        if (Schema::hasTable('tickets') && Schema::hasTable('ticket_manager_assignments')) {
            DB::table('tickets')
                ->whereNotNull('is_assign')
                ->orderBy('id')
                ->chunkById(100, function ($tickets) {
                    foreach ($tickets as $ticket) {
                        DB::table('ticket_manager_assignments')->updateOrInsert(
                            [
                                'ticket_id' => $ticket->id,
                                'user_id' => $ticket->is_assign,
                            ],
                            [
                                'is_primary' => true,
                                'created_at' => $ticket->created_at ?? now(),
                                'updated_at' => $ticket->updated_at ?? now(),
                            ]
                        );
                    }
                });

            DB::table('ticket_manager_assignments')
                ->where('is_primary', false)
                ->whereIn('ticket_id', function ($query) {
                    $query->select('ticket_id')
                        ->from('ticket_manager_assignments')
                        ->where('is_primary', true);
                })
                ->delete();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_employee_assignments');
        Schema::dropIfExists('ticket_manager_assignments');
    }
};
