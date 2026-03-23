<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeededPortalPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_studio_admin_and_employee_roles_keep_required_portal_permissions(): void
    {
        $this->seed(PermissionTableSeeder::class);

        $studioAdminRole = Role::query()->where('name', User::ROLE_STUDIO_ADMIN)->firstOrFail();
        $employeeRole = Role::query()->where('name', User::ROLE_EMPLOYEE)->firstOrFail();

        $this->assertTrue($studioAdminRole->hasPermission('dashboard manage'));
        $this->assertTrue($studioAdminRole->hasPermission('ticket manage'));
        $this->assertTrue($studioAdminRole->hasPermission('ticket reply'));

        $this->assertTrue($employeeRole->hasPermission('ticket manage'));
        $this->assertTrue($employeeRole->hasPermission('ticket reply'));
        $this->assertFalse($employeeRole->hasPermission('dashboard manage'));
    }
}
