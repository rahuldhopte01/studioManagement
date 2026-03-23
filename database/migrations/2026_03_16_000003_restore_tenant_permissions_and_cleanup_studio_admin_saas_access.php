<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $superAdminRole = Role::query()->where('name', User::ROLE_SUPER_ADMIN)->first();
        $studioAdminRole = Role::query()->where('name', User::ROLE_STUDIO_ADMIN)->first();
        $superAdmin = User::query()->where('type', User::ROLE_SUPER_ADMIN)->orderBy('id')->first();

        if ($superAdminRole && $superAdmin) {
            $legacyTenantPermissions = [
                'dashboard manage',
                'user manage',
                'user create',
                'user show',
                'user edit',
                'user delete',
                'user profile manage',
                'user reset password',
                'user login manage',
                'studio manage',
                'studio create',
                'studio edit',
                'studio delete',
                'language manage',
                'language create',
                'language change',
                'language enable/disable',
                'language delete',
                'ticket manage',
                'ticket manage all',
                'ticket create',
                'ticket edit',
                'ticket show',
                'ticket delete',
                'ticket export',
                'ticket reply',
                'tiketnote store',
                'faq manage',
                'faq create',
                'faq edit',
                'faq show',
                'faq delete',
                'knowledgebase manage',
                'knowledgebase create',
                'knowledgebase edit',
                'knowledgebase show',
                'knowledgebase delete',
                'knowledgebase-category manage',
                'knowledgebase-category create',
                'knowledgebase-category show',
                'knowledgebase-category edit',
                'knowledgebase-category delete',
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
                'notification-template manage',
                'notification-template view',
                'notification-template edit',
                'email-template manage',
                'email-template edit',
                'email-template view',
                'category manage',
                'category create',
                'category edit',
                'category delete',
                'priority manage',
                'priority create',
                'priority edit',
                'priority delete',
                'role manage',
                'role create',
                'role edit',
                'role delete',
                'settings manage',
                'custom field manage',
                'custom field create',
                'custom field edit',
                'custom field delete',
                'billing manage',
                'billing checkout',
                'seat-request manage',
                'seat-request approve',
                'seat-request reject',
            ];

            foreach ($legacyTenantPermissions as $permissionName) {
                $permission = Permission::firstOrCreate(
                    ['name' => $permissionName],
                    [
                        'guard_name' => 'web',
                        'module' => 'General',
                        'created_by' => $superAdmin->id,
                    ]
                );

                if (!$superAdminRole->hasPermission($permissionName)) {
                    $superAdminRole->givePermission($permission);
                }
            }
        }

        if ($studioAdminRole) {
            foreach ([
                'billing manage',
                'billing checkout',
                'seat-request approve',
                'seat-request reject',
            ] as $permissionName) {
                if ($studioAdminRole->hasPermission($permissionName)) {
                    $studioAdminRole->removePermission($permissionName);
                }
            }
        }
    }

    public function down(): void
    {
    }
};
