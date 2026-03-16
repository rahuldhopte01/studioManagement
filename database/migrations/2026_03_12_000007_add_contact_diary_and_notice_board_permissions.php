<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $createdBy = User::query()->where('type', User::ROLE_SUPER_ADMIN)->value('id') ?? 0;

        $permissionsByRole = [
            User::ROLE_SUPER_ADMIN => [
                'contact-diary manage',
                'contact-diary create',
                'contact-diary show',
                'contact-diary edit',
                'contact-diary delete',
                'notice-board manage',
                'notice-board create',
                'notice-board show',
                'notice-board edit',
                'notice-board delete',
            ],
            User::ROLE_STUDIO_ADMIN => [
                'contact-diary manage',
                'contact-diary show',
                'notice-board manage',
                'notice-board show',
            ],
            User::ROLE_EMPLOYEE => [
                'notice-board manage',
                'notice-board show',
            ],
        ];

        foreach ($permissionsByRole as $roleName => $permissions) {
            $role = Role::query()->where('name', $roleName)->first();

            if (!$role) {
                continue;
            }

            foreach ($permissions as $permissionName) {
                $permission = Permission::query()->firstOrCreate(
                    ['name' => $permissionName],
                    [
                        'guard_name' => 'web',
                        'module' => 'General',
                        'created_by' => $createdBy,
                    ]
                );

                if (!$role->hasPermission($permissionName)) {
                    $role->givePermission($permission);
                }
            }
        }
    }

    public function down(): void
    {
        $detachMap = [
            User::ROLE_SUPER_ADMIN => [
                'contact-diary manage',
                'contact-diary create',
                'contact-diary show',
                'contact-diary edit',
                'contact-diary delete',
                'notice-board manage',
                'notice-board create',
                'notice-board show',
                'notice-board edit',
                'notice-board delete',
            ],
            User::ROLE_STUDIO_ADMIN => [
                'contact-diary manage',
                'contact-diary show',
                'notice-board manage',
                'notice-board show',
            ],
            User::ROLE_EMPLOYEE => [
                'notice-board manage',
                'notice-board show',
            ],
        ];

        foreach ($detachMap as $roleName => $permissions) {
            $role = Role::query()->where('name', $roleName)->first();

            if (!$role) {
                continue;
            }

            $permissionIds = Permission::query()->whereIn('name', $permissions)->pluck('id');
            if ($permissionIds->isNotEmpty()) {
                $role->permissions()->detach($permissionIds);
            }
        }
    }
};
