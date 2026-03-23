<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $superAdmin = User::query()->where('type', User::ROLE_SUPER_ADMIN)->orderBy('id')->first();
        $createdBy = $superAdmin?->id ?? 1;

        $rolePermissions = [
            User::ROLE_STUDIO_ADMIN => [
                'dashboard manage',
                'user manage',
                'user create',
                'user edit',
                'user show',
                'user profile manage',
                'language manage',
                'ticket manage',
                'ticket create',
                'ticket show',
                'ticket edit',
                'ticket export',
                'ticket reply',
                'tiketnote store',
                'category manage',
                'category create',
                'category edit',
                'priority manage',
                'priority create',
                'priority edit',
                'contact-diary manage',
                'contact-diary show',
                'notice-board manage',
                'notice-board show',
                'seat-request manage',
                'seat-request create',
            ],
            User::ROLE_EMPLOYEE => [
                'notice-board manage',
                'notice-board show',
                'ticket manage',
                'ticket create',
                'ticket show',
                'ticket reply',
                'user profile manage',
                'seat-request manage',
                'seat-request create',
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissions) {
            $role = Role::query()->where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            foreach ($permissions as $permissionName) {
                $permission = Permission::firstOrCreate(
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
    }
};
