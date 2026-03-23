<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Studio;
use App\Models\User;
use App\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_redirects_to_the_expected_route_after_login(): void
    {
        $studio = Studio::create([
            'name' => 'Default Studio',
            'created_by' => 1,
        ]);

        $superAdmin = $this->makeUser('admin@example.com', User::ROLE_SUPER_ADMIN, $studio->id, 0, 0);
        $studioAdmin = $this->makeUser('studioadmin@example.com', User::ROLE_STUDIO_ADMIN, $studio->id, $superAdmin->id, $superAdmin->id);
        $employee = $this->makeUser('employee@example.com', User::ROLE_EMPLOYEE, $studio->id, $superAdmin->id, $superAdmin->id);

        $this->assignPermissions($superAdmin, ['dashboard manage']);
        $this->assignPermissions($studioAdmin, ['dashboard manage', 'ticket manage']);
        $this->assignPermissions($employee, ['ticket manage']);

        $this->post(route('login'), [
            'email' => $superAdmin->email,
            'password' => '1234',
        ])->assertRedirect(route('admin.dashboard'));

        auth()->logout();

        $this->post(route('login'), [
            'email' => $studioAdmin->email,
            'password' => '1234',
        ])->assertRedirect(route('admin.dashboard'));

        auth()->logout();

        $this->post(route('login'), [
            'email' => $employee->email,
            'password' => '1234',
        ])->assertRedirect(route('admin.new.chat'));
    }

    public function test_authenticated_users_are_redirected_away_from_public_home(): void
    {
        $studio = Studio::create([
            'name' => 'Default Studio',
            'created_by' => 1,
        ]);

        $superAdmin = $this->makeUser('admin@example.com', User::ROLE_SUPER_ADMIN, $studio->id, 0, 0);
        $employee = $this->makeUser('employee@example.com', User::ROLE_EMPLOYEE, $studio->id, $superAdmin->id, $superAdmin->id);

        $this->assignPermissions($superAdmin, ['dashboard manage']);
        $this->assignPermissions($employee, ['ticket manage']);

        $this->actingAs($superAdmin)
            ->get(route('home'))
            ->assertRedirect(route('admin.dashboard'));

        auth()->logout();

        $this->actingAs($employee)
            ->get(route('home'))
            ->assertRedirect(route('admin.new.chat'));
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
            'lang' => 'en',
        ]);
    }

    private function makeRole(string $name, int $createdBy): Role
    {
        return Role::firstOrCreate(
            ['name' => $name],
            ['created_by' => $createdBy]
        );
    }

    private function assignPermissions(User $user, array $permissions): void
    {
        $role = $this->makeRole($user->type, $user->rootOwnerId());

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
