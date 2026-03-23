<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Settings;
use App\Models\Studio;
use App\Models\StudioManagerAllocation;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TenantSeatAndStorageSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_allocated_employee_seats_only_count_active_studio_managers(): void
    {
        [$tenant, $owner, $studio] = $this->seedTenantContext();

        $activeManager = User::create([
            'name' => 'Active Manager',
            'email' => 'active.manager@example.com',
            'password' => Hash::make('1234'),
            'parent' => $owner->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $owner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $inactiveManager = User::create([
            'name' => 'Inactive Manager',
            'email' => 'inactive.manager@example.com',
            'password' => Hash::make('1234'),
            'parent' => $owner->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 0,
            'created_by' => $owner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        StudioManagerAllocation::create([
            'tenant_id' => $tenant->id,
            'studio_admin_user_id' => $activeManager->id,
            'employee_limit' => 4,
            'allocated_by_user_id' => $owner->id,
        ]);

        StudioManagerAllocation::create([
            'tenant_id' => $tenant->id,
            'studio_admin_user_id' => $inactiveManager->id,
            'employee_limit' => 7,
            'allocated_by_user_id' => $owner->id,
        ]);

        $this->assertSame(4, tenantAllocatedEmployeeSeats($tenant->id));
        $this->assertSame(10, tenantAllocatableEmployeeSeats($tenant->id));
    }

    public function test_storage_sync_counts_existing_tenant_files(): void
    {
        [$tenant, $owner, $studio] = $this->seedTenantContext();

        $logoPath = 'uploads/testing/tenant-logo-sync.txt';
        $attachmentPath = 'uploads/testing/ticket-attachment-sync.txt';

        File::ensureDirectoryExists(public_path('uploads/testing'));
        File::put(public_path($logoPath), 'tenant-logo');
        File::put(public_path($attachmentPath), 'ticket-attachment-data');

        Settings::create([
            'name' => 'light_logo',
            'value' => $logoPath,
            'created_by' => $owner->id,
            'tenant_id' => $tenant->id,
        ]);

        Ticket::create([
            'ticket_id' => 'SYNC-1001',
            'name' => 'Tenant User',
            'email' => 'tenant.user@example.com',
            'category_id' => 1,
            'priority' => 1,
            'subject' => 'Storage Sync',
            'status' => 'New Ticket',
            'description' => 'Testing storage sync',
            'created_by' => $owner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'attachments' => json_encode([$attachmentPath]),
            'type' => 'Assigned',
        ]);

        syncTenantStorageUsage($tenant->id);

        $expectedBytes = filesize(public_path($logoPath)) + filesize(public_path($attachmentPath));

        $this->assertSame($expectedBytes, tenantUsedStorageBytes($tenant->id));
        $this->assertSame(5.00, tenantStorageSummary($tenant->id)['purchased_gb']);
    }

    public function test_studio_admin_user_list_only_shows_managed_employees(): void
    {
        [$tenant, $owner, $studio] = $this->seedTenantContext();

        $studioAdminRole = Role::firstOrCreate(
            ['name' => User::ROLE_STUDIO_ADMIN],
            ['created_by' => $owner->id]
        );

        $userManagePermission = Permission::firstOrCreate(
            ['name' => 'user manage'],
            [
                'guard_name' => 'web',
                'module' => 'General',
                'created_by' => $owner->id,
            ]
        );

        $studioAdminRole->givePermission($userManagePermission);

        $studioAdmin = User::create([
            'name' => 'Studio Admin',
            'email' => 'studio.manager@example.com',
            'password' => Hash::make('1234'),
            'parent' => $owner->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $owner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);
        $studioAdmin->addRole($studioAdminRole);

        User::create([
            'name' => 'Managed Employee',
            'email' => 'managed.employee@example.com',
            'password' => Hash::make('1234'),
            'parent' => $studioAdmin->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 1,
            'created_by' => $owner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        User::create([
            'name' => 'Owner Employee',
            'email' => 'owner.employee@example.com',
            'password' => Hash::make('1234'),
            'parent' => $owner->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 1,
            'created_by' => $owner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $response = $this->actingAs($studioAdmin)->get(route('admin.users'));

        $response->assertOk();
        $response->assertSee('managed.employee@example.com');
        $response->assertDontSee('admin@example.com');
        $response->assertDontSee('owner.employee@example.com');
    }

    public function test_tenant_owner_created_employee_is_auto_assigned_to_default_studio_manager(): void
    {
        Mail::fake();

        [$tenant, $owner, $studio] = $this->seedTenantContext();

        $ownerRole = Role::firstOrCreate(
            ['name' => User::ROLE_SUPER_ADMIN],
            ['created_by' => $owner->id]
        );
        $managerRole = Role::firstOrCreate(
            ['name' => User::ROLE_STUDIO_ADMIN],
            ['created_by' => $owner->id]
        );
        $employeeRole = Role::firstOrCreate(
            ['name' => User::ROLE_EMPLOYEE],
            ['created_by' => $owner->id]
        );
        $userCreatePermission = Permission::firstOrCreate(
            ['name' => 'user create'],
            [
                'guard_name' => 'web',
                'module' => 'General',
                'created_by' => $owner->id,
            ]
        );

        $ownerRole->givePermission($userCreatePermission);
        $managerRole->givePermission($userCreatePermission);
        $owner->addRole($ownerRole);

        $manager = User::create([
            'name' => 'Studio Admin',
            'email' => 'auto.assign.manager@example.com',
            'password' => Hash::make('1234'),
            'parent' => $owner->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $owner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);
        $manager->addRole($managerRole);

        StudioManagerAllocation::create([
            'tenant_id' => $tenant->id,
            'studio_admin_user_id' => $manager->id,
            'employee_limit' => 2,
            'allocated_by_user_id' => $owner->id,
        ]);

        $response = $this->actingAs($owner)
            ->post(route('admin.users.store'), [
                'name' => 'Tenant Created Employee',
                'email' => 'tenant.created.employee@example.com',
                'role' => $employeeRole->id,
                'mobile_no' => '+491111111111',
                'studio_id' => $studio->id,
            ]);

        $response->assertRedirect(route('admin.users'));

        $this->assertDatabaseHas('users', [
            'email' => 'tenant.created.employee@example.com',
            'parent' => $manager->id,
            'tenant_id' => $tenant->id,
            'studio_id' => $studio->id,
            'type' => User::ROLE_EMPLOYEE,
        ]);
    }

    public function test_tenant_owner_cannot_create_employee_without_login_enabled_studio_manager(): void
    {
        Mail::fake();

        [$tenant, $owner, $studio] = $this->seedTenantContext();

        $ownerRole = Role::firstOrCreate(
            ['name' => User::ROLE_SUPER_ADMIN],
            ['created_by' => $owner->id]
        );
        $employeeRole = Role::firstOrCreate(
            ['name' => User::ROLE_EMPLOYEE],
            ['created_by' => $owner->id]
        );
        $userCreatePermission = Permission::firstOrCreate(
            ['name' => 'user create'],
            [
                'guard_name' => 'web',
                'module' => 'General',
                'created_by' => $owner->id,
            ]
        );
        $ownerRole->givePermission($userCreatePermission);
        $owner->addRole($ownerRole);

        $response = $this->actingAs($owner)
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), [
                'name' => 'Blocked Employee',
                'email' => 'blocked.no.manager@example.com',
                'role' => $employeeRole->id,
                'mobile_no' => '+492222222222',
                'studio_id' => $studio->id,
            ]);

        $response->assertRedirect(route('admin.users.create'));
        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('users', [
            'email' => 'blocked.no.manager@example.com',
        ]);
    }

    private function seedTenantContext(): array
    {
        $owner = User::create([
            'name' => 'Tenant Owner',
            'email' => 'admin@example.com',
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_SUPER_ADMIN,
            'is_enable_login' => 1,
            'created_by' => 0,
            'lang' => 'en',
        ]);

        $tenant = Tenant::create([
            'name' => 'Acme Fitness',
            'slug' => 'acme-fitness',
            'status' => 'active',
            'owner_user_id' => $owner->id,
        ]);

        $studio = Studio::create([
            'name' => 'Main Studio',
            'created_by' => $owner->id,
            'tenant_id' => $tenant->id,
        ]);

        $owner->tenant_id = $tenant->id;
        $owner->studio_id = $studio->id;
        $owner->save();

        $plan = Plan::create([
            'name' => 'Starter 15',
            'seat_limit' => 15,
            'storage_limit_bytes' => 5 * 1024 * 1024 * 1024,
            'monthly_price' => 49,
            'stripe_price_id' => 'price_starter_15',
            'is_active' => true,
        ]);

        TenantSubscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'seat_limit_snapshot' => $plan->seat_limit,
            'storage_limit_bytes_snapshot' => $plan->storage_limit_bytes,
            'provider' => 'manual',
            'starts_at' => now(),
            'renews_at' => now()->addMonth(),
        ]);

        return [$tenant, $owner, $studio];
    }
}
