<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::firstOrCreate(
            ['name' => 'ticket create'],
            [
                'guard_name' => 'web',
                'module' => 'General',
                'created_by' => User::query()->where('type', User::ROLE_SUPER_ADMIN)->value('id') ?? 0,
            ]
        );

        $employeeRole = Role::query()->where('name', User::ROLE_EMPLOYEE)->first();

        if ($employeeRole && !$employeeRole->hasPermission('ticket create')) {
            $employeeRole->givePermission($permission);
        }
    }

    public function down(): void
    {
        $employeeRole = Role::query()->where('name', User::ROLE_EMPLOYEE)->first();
        $permission = Permission::query()->where('name', 'ticket create')->first();

        if ($employeeRole && $permission && $employeeRole->hasPermission('ticket create')) {
            $employeeRole->permissions()->detach($permission->id);
        }
    }
};
