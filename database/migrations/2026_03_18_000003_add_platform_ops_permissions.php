<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $role = Role::query()->where('name', 'platform_owner')->where('guard_name', 'web')->first();

        if (!$role) {
            return;
        }

        $permissions = [
            'platform top-up-product manage',
            'platform billing manage',
            'platform analytics manage',
            'platform settings manage',
        ];

        foreach ($permissions as $name) {
            $permission = Permission::query()->firstOrCreate(
                ['name' => $name],
                [
                    'guard_name' => 'web',
                    'module' => 'Platform',
                    'created_by' => 0,
                ]
            );

            if (!$role->hasPermission($name)) {
                $role->givePermission($permission);
            }
        }
    }

    public function down(): void
    {
        //
    }
};
