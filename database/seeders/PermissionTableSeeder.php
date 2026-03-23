<?php

namespace Database\Seeders;

use App\Models\Studio;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PermissionTableSeeder extends Seeder
{
    public function run(): void
    {
        $studioId = Studio::query()->orderBy('id')->value('id');
        $tenantId = Tenant::query()->orderBy('id')->value('id');

        $ensureRole = function (string $name, int $createdBy = 0): Role {
            $role = Role::where('name', $name)->where('guard_name', 'web')->first();
            if (!$role) {
                $role = Role::create([
                    'name' => $name,
                    'created_by' => $createdBy,
                ]);
            }

            return $role;
        };

        $ensurePermission = function (string $name, int $createdBy = 0, string $module = 'General'): Permission {
            $permission = Permission::where('name', $name)->first();
            if (!$permission) {
                $permission = Permission::create([
                    'name' => $name,
                    'guard_name' => 'web',
                    'module' => $module,
                    'created_by' => $createdBy,
                ]);
            }

            return $permission;
        };

        $assignRoleToUsersByType = function (string $type, Role $role): void {
            User::where('type', $type)->get()->each(function (User $user) use ($role) {
                if (!$user->hasRole($role->name)) {
                    $user->addRole($role);
                }
            });
        };

        $platformOwner = User::where('type', User::ROLE_PLATFORM_OWNER)->first();
        if (empty($platformOwner)) {
            $platformOwner = new User();
            $platformOwner->name = 'Platform Owner';
            $platformOwner->email = 'platformowner@example.com';
            $platformOwner->password = Hash::make(1234);
            $platformOwner->avatar = 'uploads/users-avatar/avatar.png';
            $platformOwner->parent = 0;
            $platformOwner->type = User::ROLE_PLATFORM_OWNER;
            $platformOwner->mobile_number = '+491000000000';
            $platformOwner->is_enable_login = 1;
            $platformOwner->lang = 'en';
            $platformOwner->created_by = 0;
            $platformOwner->studio_id = $studioId;
            $platformOwner->tenant_id = null;
            $platformOwner->save();
        }

        $platformOwnerRole = $ensureRole(User::ROLE_PLATFORM_OWNER, 0);

        $platformPermissions = [
            'platform dashboard manage',
            'platform tenant manage',
            'platform plan manage',
            'platform top-up-product manage',
            'platform billing manage',
            'platform analytics manage',
            'platform settings manage',
            'platform subscription manage',
        ];
        foreach ($platformPermissions as $value) {
            $permission = $ensurePermission($value, 0, 'Platform');
            if (!$platformOwnerRole->hasPermission($value)) {
                $platformOwnerRole->givePermission($permission);
            }
        }
        $assignRoleToUsersByType(User::ROLE_PLATFORM_OWNER, $platformOwnerRole);

        $admin = User::where('type', User::ROLE_SUPER_ADMIN)->first();
        if (empty($admin)) {
            $admin = new User();
            $admin->name = 'Super Admin';
            $admin->email  = 'admin@example.com';
            $admin->password = Hash::make(1234);
            $admin->avatar =  'uploads/users-avatar/avatar.png';
            $admin->parent = 0;
            $admin->type = User::ROLE_SUPER_ADMIN;
            $admin->mobile_number = "+911023012546";
            $admin->is_enable_login  = 1;
            $admin->lang =  'en';
            $admin->created_by =  0;
            $admin->studio_id = $studioId;
            $admin->tenant_id = $tenantId;
            $admin->save();
        }
        $adminRole = $ensureRole(User::ROLE_SUPER_ADMIN, 0);
        $assignRoleToUsersByType(User::ROLE_SUPER_ADMIN, $adminRole);
        $adminPermission = [
            'studio manage',
            'studio create',
            'studio edit',
            'studio delete',
            // dashboard
            'dashboard manage',
            // users
            'user manage',
            'user create',
            'user show',
            'user edit',
            'user delete',
            'user profile manage',
            'user reset password',
            'user login manage',
            // userlog
            'userlog manage',
            'userlog show',
            'userlog delete',
            // language
            'language manage',
            'language create',
            'language change',
            'language enable/disable',
            'language delete',
            // tickets
            'ticket manage',
            'ticket manage all',
            'ticket create',
            'ticket edit',
            'ticket show',
            'ticket delete',
            'ticket export',
            'ticket reply',
            'tiketnote store',
            // faq
            'faq manage',
            'faq create',
            'faq edit',
            'faq show',
            'faq delete',
            // knowledgebase
            'knowledgebase manage',
            'knowledgebase create',
            'knowledgebase edit',
            'knowledgebase show',
            'knowledgebase delete',
            // contact diary
            'contact-diary manage',
            'contact-diary create',
            'contact-diary show',
            'contact-diary edit',
            'contact-diary delete',
            // notice board
            'notice-board manage',
            'notice-board create',
            'notice-board show',
            'notice-board edit',
            'notice-board delete',
            // SaaS billing
            'billing manage',
            'billing checkout',
            'seat-request manage',
            'seat-request approve',
            'seat-request reject',
            // knowledgebase category
            'knowledgebase-category manage',
            'knowledgebase-category create',
            'knowledgebase-category show',
            'knowledgebase-category edit',
            'knowledgebase-category delete',
            // notification
            'notification-template manage',
            'notification-template view',
            'notification-template edit',
            // emailtemplate
            'email-template manage',
            'email-template edit',
            'email-template view',
            // ticket category
            'category manage',
            'category create',
            'category edit',
            'category delete',
            // ticket priority
            'priority manage',
            'priority create',
            'priority edit',
            'priority delete',
            //  roles permissions
            'role manage',
            'role create',
            'role edit',
            'role delete',
            // company setting
            'settings manage',
            // custom field
            'custom field manage',
            'custom field create',
            'custom field edit',
            'custom field delete',
        ];
        if (!empty($adminRole)) {
            foreach ($adminPermission as $key => $value) {
                $permission = $ensurePermission($value, $admin->id, 'General');
                if (!$adminRole->hasPermission($value)) {
                    $adminRole->givePermission($permission);
                }
            }
        }

        $agentRole = $ensureRole(User::ROLE_STUDIO_ADMIN, $admin->id);
        $agentPermissions = [
            // dashboard
            'dashboard manage',
            // users
            'user manage',
            'user create',
            'user edit',
            'user show',
            // language
            'language manage',
            // tickets
            'ticket manage',
            'ticket create',
            'ticket show',
            'ticket edit',
            'ticket export',
            'ticket reply',
            'tiketnote store',
            'user profile manage',
            // setup
            'category manage',
            'category create',
            'category edit',
            'priority manage',
            'priority create',
            'priority edit',
            // view-only business modules
            'contact-diary manage',
            'contact-diary show',
            'notice-board manage',
            'notice-board show',
            'seat-request manage',
            'seat-request create',
        ];

        if (!empty($agentRole)) {
            foreach ($agentPermissions as $key => $value) {
                $permission = $ensurePermission($value, $admin->id, 'General');

                if (!$agentRole->hasPermission($value)) {
                    $agentRole->givePermission($permission);
                }
            }
        }
        $assignRoleToUsersByType(User::ROLE_STUDIO_ADMIN, $agentRole);

        $employeeRole = $ensureRole(User::ROLE_EMPLOYEE, $admin->id);

        $employeePermissions = [
            'notice-board manage',
            'notice-board show',
            'ticket manage',
            'ticket create',
            'ticket show',
            'ticket reply',
            'user profile manage',
            'seat-request manage',
            'seat-request create',
        ];

        if (!empty($employeeRole)) {
            foreach ($employeePermissions as $value) {
                $permission = $ensurePermission($value, $admin->id, 'General');

                if (!$employeeRole->hasPermission($value)) {
                    $employeeRole->givePermission($permission);
                }
            }
        }
        $assignRoleToUsersByType(User::ROLE_EMPLOYEE, $employeeRole);
    }
}
