<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $defaultStudioId = DB::table('studios')->orderBy('id')->value('id');

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'studio_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('studio_id')->nullable()->after('created_by');
            });
        }

        if (Schema::hasTable('categories') && !Schema::hasColumn('categories', 'studio_id')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->unsignedBigInteger('studio_id')->nullable()->after('created_by');
            });
        }

        if (Schema::hasTable('priorities') && !Schema::hasColumn('priorities', 'studio_id')) {
            Schema::table('priorities', function (Blueprint $table) {
                $table->unsignedBigInteger('studio_id')->nullable()->after('created_by');
            });
        }

        if (Schema::hasTable('tickets')) {
            Schema::table('tickets', function (Blueprint $table) {
                if (!Schema::hasColumn('tickets', 'studio_id')) {
                    $table->unsignedBigInteger('studio_id')->nullable()->after('created_by');
                }
                if (!Schema::hasColumn('tickets', 'escalated_by_user_id')) {
                    $table->unsignedBigInteger('escalated_by_user_id')->nullable()->after('studio_id');
                }
                if (!Schema::hasColumn('tickets', 'escalated_at')) {
                    $table->timestamp('escalated_at')->nullable()->after('escalated_by_user_id');
                }
                if (!Schema::hasColumn('tickets', 'escalation_note')) {
                    $table->text('escalation_note')->nullable()->after('escalated_at');
                }
            });
        }

        if ($defaultStudioId) {
            DB::table('users')->whereNull('studio_id')->update(['studio_id' => $defaultStudioId]);
            DB::table('categories')->whereNull('studio_id')->update(['studio_id' => $defaultStudioId]);
            DB::table('priorities')->whereNull('studio_id')->update(['studio_id' => $defaultStudioId]);
            DB::table('tickets')->whereNull('studio_id')->update(['studio_id' => $defaultStudioId]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tickets')) {
            Schema::table('tickets', function (Blueprint $table) {
                foreach (['studio_id', 'escalated_by_user_id', 'escalated_at', 'escalation_note'] as $column) {
                    if (Schema::hasColumn('tickets', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('priorities') && Schema::hasColumn('priorities', 'studio_id')) {
            Schema::table('priorities', function (Blueprint $table) {
                $table->dropColumn('studio_id');
            });
        }

        if (Schema::hasTable('categories') && Schema::hasColumn('categories', 'studio_id')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropColumn('studio_id');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'studio_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('studio_id');
            });
        }
    }
};
