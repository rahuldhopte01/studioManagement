<?php

namespace Database\Seeders;

use App\Models\Studio;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PermissionTableSeeder extends Seeder
{
    public function run(): void
    {
        $studioId = Studio::query()->orderBy('id')->value('id');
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
            $admin->save();

            $role = Role::where('name', User::ROLE_SUPER_ADMIN)->where('guard_name', 'web')->exists();
            if (!$role) {
                $adminRole = Role::create(
                    [
                        'name' => User::ROLE_SUPER_ADMIN,
                        'created_by' => 0,
                    ]
                );
            }
            $adminRole = Role::where('name', User::ROLE_SUPER_ADMIN)->first();
            $admin->addRole($adminRole);
        }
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
        $adminRole = Role::where('name', User::ROLE_SUPER_ADMIN)->first();
        if (!empty($adminRole)) {
            foreach ($adminPermission as $key => $value) {
                $permission = Permission::where('name', $value)->first();
                if (empty($permission)) {
                    $permission = Permission::create([
                        'name' => $value,
                        'guard_name' => 'web',
                        'module' => 'General',
                        'created_by' => $admin->id
                    ]);
                }
                if (!$adminRole->hasPermission($value)) {
                    $adminRole->givePermission($permission);
                }
            }
        }

        $studioAdminExists = Role::where('name', User::ROLE_STUDIO_ADMIN)->where('guard_name', 'web')->exists();
        if (!$studioAdminExists) {
            $agentRole  = Role::create(
                [
                    'name' => User::ROLE_STUDIO_ADMIN,
                    'created_by' => $admin->id,
                ]
            );
        }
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
        ];

        $agentRole = Role::Where('name', User::ROLE_STUDIO_ADMIN)->first();
        if (!empty($agentRole)) {
            foreach ($agentPermissions as $key => $value) {
                $permission = Permission::Where('name', $value)->first();
                if (empty($permission)) {
                    $permission = Permission::create([
                        'name' => $value,
                        'guard_name' => 'web',
                        'module' => 'General',
                        'created_by' => $admin->id
                    ]);
                }

                if (!$agentRole->hasPermission($value)) {
                    $agentRole->givePermission($permission);
                }
            }
        }


        $agent = User::where('type', User::ROLE_STUDIO_ADMIN)->first();

        try {
            $assigned_role = $agent->roles->first();
        } catch (\Exception $e) {
            $assigned_role = null;
        }
        if (!$assigned_role && !empty($agent)) {
            $agent->addRole($agentRole);
        }

        $employeeExists = Role::where('name', User::ROLE_EMPLOYEE)->where('guard_name', 'web')->exists();
        if (!$employeeExists) {
            $employeeRole = Role::create(
                [
                    'name' => User::ROLE_EMPLOYEE,
                    'created_by' => $admin->id,
                ]
            );
        }

        $employeePermissions = [
            'notice-board manage',
            'notice-board show',
            'ticket manage',
            'ticket create',
            'ticket show',
            'ticket reply',
            'user profile manage',
        ];

        $employeeRole = Role::where('name', User::ROLE_EMPLOYEE)->first();
        if (!empty($employeeRole)) {
            foreach ($employeePermissions as $value) {
                $permission = Permission::where('name', $value)->first();
                if (empty($permission)) {
                    $permission = Permission::create([
                        'name' => $value,
                        'guard_name' => 'web',
                        'module' => 'General',
                        'created_by' => $admin->id,
                    ]);
                }

                if (!$employeeRole->hasPermission($value)) {
                    $employeeRole->givePermission($permission);
                }
            }
        }
    }
}
