<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\Studio;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        $studioId = Studio::query()->orderBy('id')->value('id');
        $tenantId = Tenant::query()->orderBy('id')->value('id');

        $platformOwnerRole = Role::firstOrCreate(
            ['name' => User::ROLE_PLATFORM_OWNER],
            ['created_by' => 0]
        );

        $platformOwner = User::firstOrCreate(
            ['email' => 'platformowner@example.com'],
            [
                'name' => 'Platform Owner',
                'password' => Hash::make(1234),
                'avatar' => 'uploads/users-avatar/avatar.png',
                'parent' => 0,
                'type' => User::ROLE_PLATFORM_OWNER,
                'mobile_number' => '+491000000000',
                'is_enable_login' => 1,
                'lang' => 'en',
                'created_by' => 0,
                'studio_id' => $studioId,
                'tenant_id' => null,
            ]
        );

        if (!$platformOwner->hasRole(User::ROLE_PLATFORM_OWNER)) {
            $platformOwner->addRole($platformOwnerRole);
        }

        $permissionsByRole = [
            User::ROLE_PLATFORM_OWNER => [
                'platform dashboard manage',
                'platform tenant manage',
                'platform plan manage',
                'platform subscription manage',
            ],
            User::ROLE_SUPER_ADMIN => [
                'billing manage',
                'billing checkout',
                'seat-request manage',
                'seat-request approve',
                'seat-request reject',
            ],
            User::ROLE_STUDIO_ADMIN => [
                'seat-request manage',
                'seat-request create',
            ],
        ];

        foreach ($permissionsByRole as $roleName => $permissions) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            foreach ($permissions as $permissionName) {
                $permission = Permission::firstOrCreate(
                    ['name' => $permissionName],
                    [
                        'guard_name' => 'web',
                        'module' => str_starts_with($permissionName, 'platform') ? 'Platform' : 'Billing',
                        'created_by' => 0,
                    ]
                );

                if (!$role->hasPermission($permissionName)) {
                    $role->givePermission($permission);
                }
            }
        }

        User::query()
            ->whereIn('type', [User::ROLE_SUPER_ADMIN, User::ROLE_STUDIO_ADMIN, User::ROLE_EMPLOYEE])
            ->whereNull('tenant_id')
            ->update(['tenant_id' => $tenantId]);
    }

    public function down(): void
    {
    }
};
