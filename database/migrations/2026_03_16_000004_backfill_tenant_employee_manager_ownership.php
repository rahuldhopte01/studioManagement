<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $employees = DB::table('users')
            ->whereNotNull('tenant_id')
            ->whereIn('type', ['employee', 'customer'])
            ->orderBy('id')
            ->get();

        foreach ($employees as $employee) {
            $parent = $employee->parent ? DB::table('users')->where('id', $employee->parent)->first() : null;

            $parentIsValidManager = $parent
                && (int) $parent->tenant_id === (int) $employee->tenant_id
                && (int) $parent->studio_id === (int) $employee->studio_id
                && (int) $parent->is_enable_login === 1
                && in_array($parent->type, ['studio_admin', 'agent'], true);

            if ($parentIsValidManager) {
                continue;
            }

            $defaultManager = DB::table('users')
                ->where('tenant_id', $employee->tenant_id)
                ->where('studio_id', $employee->studio_id)
                ->where('is_enable_login', 1)
                ->whereIn('type', ['studio_admin', 'agent'])
                ->orderBy('id')
                ->first();

            if (!$defaultManager) {
                continue;
            }

            DB::table('users')
                ->where('id', $employee->id)
                ->update([
                    'parent' => $defaultManager->id,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        //
    }
};
