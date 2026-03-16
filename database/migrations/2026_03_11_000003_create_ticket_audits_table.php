<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ticket_audits')) {
            Schema::create('ticket_audits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('ticket_id');
                $table->unsignedBigInteger('studio_id')->nullable();
                $table->string('action');
                $table->unsignedBigInteger('performed_by')->nullable();
                $table->json('old_value')->nullable();
                $table->json('new_value')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_audits');
    }
};
