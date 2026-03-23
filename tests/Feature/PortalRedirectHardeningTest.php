<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalRedirectHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_studio_admin_falls_back_to_conversation_portal_when_dashboard_access_has_drifted(): void
    {
        [$superAdmin, $studioAdmin] = $this->makeBaseUsers();

        $this->assignPermissions($superAdmin, ['dashboard manage']);
        $this->assignPermissions($studioAdmin, ['ticket manage']);

        $this->withSession(['url.intended' => route('admin.dashboard')])
            ->post(route('login'), [
                'email' => $studioAdmin->email,
                'password' => '1234',
            ])
            ->assertRedirect(route('admin.new.chat'));
    }

    public function test_employee_without_dashboard_access_still_lands_on_conversation_when_ticket_portal_access_exists(): void
    {
        [$superAdmin, , $employee] = $this->makeBaseUsers();

        $this->assignPermissions($superAdmin, ['dashboard manage']);
        $this->assignPermissions($employee, ['ticket manage']);

        $this->post(route('login'), [
            'email' => $employee->email,
            'password' => '1234',
        ])
            ->assertRedirect(route('admin.new.chat'));

        $this->assertAuthenticatedAs($employee);
    }

    public function test_conversation_entry_returns_403_when_ticket_permission_is_missing(): void
    {
        [, $studioAdmin] = $this->makeBaseUsers();
        $this->assignPermissions($studioAdmin, ['dashboard manage']);

        $this->actingAs($studioAdmin)
            ->get(route('admin.new.chat'))
            ->assertForbidden();
    }

    public function test_disabled_portal_user_is_logged_out_and_redirected_to_login(): void
    {
        [, , $employee] = $this->makeBaseUsers();
        $employee->update(['is_enable_login' => 0]);

        $this->assignPermissions($employee, ['ticket manage']);

        $this->actingAs($employee)
            ->get(route('admin.new.chat'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    private function makeBaseUsers(): array
    {
        $studio = Studio::create([
            'name' => 'Default Studio',
            'created_by' => 1,
        ]);

        $superAdmin = $this->makeUser('portal-admin@example.com', User::ROLE_SUPER_ADMIN, $studio->id, 0, 0);
        $studioAdmin = $this->makeUser('portal-studioadmin@example.com', User::ROLE_STUDIO_ADMIN, $studio->id, $superAdmin->id, $superAdmin->id);
        $employee = $this->makeUser('portal-employee@example.com', User::ROLE_EMPLOYEE, $studio->id, $superAdmin->id, $superAdmin->id);

        return [$superAdmin, $studioAdmin, $employee];
    }

    private function makeUser(string $email, string $type, int $studioId, int $parent, int $createdBy): User
    {
        return User::create([
            'name' => ucfirst(str_replace('@example.com', '', $email)),
            'email' => $email,
            'password' => Hash::make('1234'),
            'parent' => $parent,
            'type' => $type,
            'is_enable_login' => 1,
            'created_by' => $createdBy,
            'studio_id' => $studioId,
        ]);
    }

    private function assignPermissions(User $user, array $permissions): void
    {
        $role = Role::firstOrCreate(
            ['name' => $user->type],
            ['created_by' => $user->rootOwnerId()]
        );

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate(
                ['name' => $permissionName],
                [
                    'guard_name' => 'web',
                    'module' => 'General',
                    'created_by' => 0,
                ]
            );

            if (!$role->hasPermission($permissionName)) {
                $role->givePermission($permission);
            }

            if (!$user->isAbleTo($permissionName)) {
                $user->givePermission($permission);
            }
        }

        if (!$user->hasRole($role->name)) {
            $user->addRole($role);
        }
    }
}
