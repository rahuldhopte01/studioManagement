<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Plan;
use App\Models\Role;
use App\Models\SeatRequest;
use App\Models\Studio;
use App\Models\StudioManagerAllocation;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SeatAllocationEnforcementTest extends TestCase
{
    use RefreshDatabase;

    public function test_studio_admin_cannot_create_employee_beyond_allocated_limit_even_if_tenant_has_free_seats(): void
    {
        Mail::fake();

        [$owner, $studioAdmin, $employeeRole, $studio] = $this->seedSeatAllocationContext();

        User::create([
            'name' => 'Existing Employee',
            'email' => 'existing.employee@example.com',
            'password' => Hash::make('1234'),
            'parent' => $studioAdmin->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 1,
            'created_by' => $owner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $owner->tenant_id,
            'lang' => 'en',
        ]);

        $response = $this->actingAs($studioAdmin)
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), [
                'name' => 'Blocked Employee',
                'email' => 'blocked.employee@example.com',
                'role' => $employeeRole->id,
                'mobile_no' => '+491234567890',
                'password_switch' => 'on',
            ]);

        $response->assertRedirect(route('admin.users.create'));
        $response->assertSessionHas('error');
        $this->assertStringContainsString(
            'employee allocation limit',
            session('error')
        );
        $this->assertDatabaseMissing('users', [
            'email' => 'blocked.employee@example.com',
        ]);
    }

    public function test_tenant_owner_can_approve_pending_seat_request_from_available_pool(): void
    {
        [$owner, $studioAdmin] = $this->seedSeatAllocationContext();

        $seatRequest = SeatRequest::create([
            'tenant_id' => $owner->tenant_id,
            'studio_admin_user_id' => $studioAdmin->id,
            'requested_by_user_id' => $studioAdmin->id,
            'requested_employee_seats' => 1,
            'status' => 'pending',
            'reason' => 'Need one more branch employee.',
        ]);

        $response = $this->actingAs($owner)
            ->post(route('admin.seat-requests.approve', $seatRequest));

        $response->assertRedirect(route('admin.seat-requests.index'));
        $response->assertSessionHas('success');

        $seatRequest->refresh();
        $allocation = StudioManagerAllocation::where('studio_admin_user_id', $studioAdmin->id)->first();

        $this->assertSame('approved', $seatRequest->status);
        $this->assertSame($owner->id, (int) $seatRequest->reviewed_by_user_id);
        $this->assertSame(2, (int) $allocation->employee_limit);
    }

    private function seedSeatAllocationContext(): array
    {
        $owner = User::create([
            'name' => 'Tenant Owner',
            'email' => 'owner@example.com',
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
            'name' => 'Starter 3',
            'seat_limit' => 3,
            'storage_limit_bytes' => 5 * 1024 * 1024 * 1024,
            'monthly_price' => 29,
            'stripe_price_id' => 'price_starter_3',
            'is_active' => true,
        ]);

        TenantSubscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'seat_limit_snapshot' => 3,
            'storage_limit_bytes_snapshot' => $plan->storage_limit_bytes,
            'provider' => 'stripe',
            'starts_at' => now(),
            'renews_at' => now()->addMonth(),
        ]);

        $studioAdminRole = Role::firstOrCreate(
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

        $studioAdminRole->givePermission($userCreatePermission);

        $studioAdmin = User::create([
            'name' => 'Studio Admin',
            'email' => 'manager@example.com',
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

        StudioManagerAllocation::create([
            'tenant_id' => $tenant->id,
            'studio_admin_user_id' => $studioAdmin->id,
            'employee_limit' => 1,
            'allocated_by_user_id' => $owner->id,
        ]);

        return [$owner, $studioAdmin, $employeeRole, $studio];
    }
}
