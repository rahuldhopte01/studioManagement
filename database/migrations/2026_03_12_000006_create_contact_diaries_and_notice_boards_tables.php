<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('contact_diaries')) {
            Schema::create('contact_diaries', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email');
                $table->string('phone');
                $table->string('subject');
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('contact_diary_studio')) {
            Schema::create('contact_diary_studio', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contact_diary_id')->constrained('contact_diaries')->cascadeOnDelete();
                $table->foreignId('studio_id')->constrained('studios')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['contact_diary_id', 'studio_id']);
            });
        }

        if (!Schema::hasTable('notice_boards')) {
            Schema::create('notice_boards', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('description');
                $table->date('publish_date');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('notice_board_studio')) {
            Schema::create('notice_board_studio', function (Blueprint $table) {
                $table->id();
                $table->foreignId('notice_board_id')->constrained('notice_boards')->cascadeOnDelete();
                $table->foreignId('studio_id')->constrained('studios')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['notice_board_id', 'studio_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notice_board_studio');
        Schema::dropIfExists('notice_boards');
        Schema::dropIfExists('contact_diary_studio');
        Schema::dropIfExists('contact_diaries');
    }
};
