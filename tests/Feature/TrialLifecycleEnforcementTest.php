<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Studio;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Services\TenantProvisioningService;
use App\Services\TenantSyncService;
use Database\Seeders\PermissionTableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TrialLifecycleEnforcementTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_tenant_starts_with_seven_day_trial_and_trial_entitlements(): void
    {
        $plan = Plan::create([
            'name' => 'Starter 15',
            'seat_limit' => 15,
            'storage_limit_bytes' => 5 * 1024 * 1024 * 1024,
            'monthly_price' => 99,
            'is_active' => true,
            'display_order' => 1,
            'trial_days' => 7,
        ]);

        $tenant = app(TenantProvisioningService::class)->createTenant([
            'tenant_name' => 'Trial Tenant',
            'owner_name' => 'Trial Owner',
            'owner_email' => 'trial-owner@example.com',
            'owner_password' => '1234',
            'plan_id' => $plan->id,
        ]);

        $tenant->refresh();
        $subscription = activeTenantSubscription($tenant->id);

        $this->assertSame('trial_active', $tenant->lifecycle_status);
        $this->assertNotNull($tenant->trial_starts_at);
        $this->assertNotNull($tenant->trial_ends_at);
        $this->assertSame(7, (int) $tenant->trial_starts_at->diffInDays($tenant->trial_ends_at));
        $this->assertNotNull($subscription);
        $this->assertSame('trialing', $subscription->status);
        $this->assertSame(15, tenantSeatSummary($tenant->id)['purchased']);
        $this->assertSame(5 * 1024 * 1024 * 1024, tenantStorageSummary($tenant->id)['purchased_bytes']);
    }

    public function test_platform_owner_can_adjust_trial_window_and_resume_access(): void
    {
        [$platformOwner, $tenant] = $this->makePlatformOwnerAndTenant();

        $newTrialEnd = now()->addDays(11)->format('Y-m-d');

        $this->actingAs($platformOwner)
            ->patch(route('platform.tenants.trial.update', $tenant), [
                'trial_ends_at' => $newTrialEnd,
            ])
            ->assertRedirect(route('platform.tenants.show', $tenant));

        $tenant->refresh();
        $this->assertSame($newTrialEnd, optional($tenant->trial_ends_at)->format('Y-m-d'));

        $tenant->update([
            'trial_starts_at' => now()->subDays(10),
            'trial_ends_at' => now()->subDay(),
            'suspended_at' => now()->subDay(),
            'lifecycle_status' => 'suspended',
        ]);

        $this->actingAs($platformOwner)
            ->post(route('platform.tenants.reactivate', $tenant))
            ->assertRedirect(route('platform.tenants.show', $tenant));

        $tenant->refresh();
        $this->assertNull($tenant->suspended_at);
        $this->assertSame('trial_active', $tenant->lifecycle_status);
        $this->assertTrue($tenant->trial_ends_at->isFuture());
    }

    public function test_suspended_tenant_owner_is_redirected_to_billing_but_staff_are_blocked(): void
    {
        [$tenant, $owner, $studioAdmin, $employee] = $this->makeSuspendedTenantUsers();

        $this->post(route('login'), [
            'email' => $owner->email,
            'password' => '1234',
        ])->assertRedirect(route('admin.billing.index'));

        auth()->logout();

        $this->actingAs($owner)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.billing.index'));

        $this->actingAs($owner)
            ->get(route('admin.billing.index'))
            ->assertOk()
            ->assertSee('Trial expired or subscription suspended');

        auth()->logout();

        $this->post(route('login'), [
            'email' => $studioAdmin->email,
            'password' => '1234',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();

        $this->post(route('login'), [
            'email' => $employee->email,
            'password' => '1234',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_payment_activation_restores_portal_access_for_tenant_users(): void
    {
        [$tenant, $owner, $studioAdmin, $employee, $plan] = $this->makeSuspendedTenantUsers();

        TenantSubscription::query()
            ->where('tenant_id', $tenant->id)
            ->update(['status' => 'superseded']);

        TenantSubscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'seat_limit_snapshot' => $plan->seat_limit,
            'storage_limit_bytes_snapshot' => $plan->storage_limit_bytes,
            'provider' => 'manual',
            'provider_status' => 'active',
            'starts_at' => now(),
            'renews_at' => now()->addMonth(),
        ]);

        app(TenantSyncService::class)->markActivated($tenant);

        $this->post(route('login'), [
            'email' => $owner->email,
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

    private function makePlatformOwnerAndTenant(): array
    {
        $platformOwner = User::create([
            'name' => 'Platform Owner',
            'email' => 'platform-owner-trial@example.com',
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_PLATFORM_OWNER,
            'is_enable_login' => 1,
            'created_by' => 0,
            'lang' => 'en',
        ]);

        $tenant = $this->makeSuspendedTenantUsers()[0];

        return [$platformOwner, $tenant];
    }

    private function makeSuspendedTenantUsers(): array
    {
        $plan = Plan::create([
            'name' => 'Starter 15',
            'seat_limit' => 15,
            'storage_limit_bytes' => 5 * 1024 * 1024 * 1024,
            'monthly_price' => 99,
            'is_active' => true,
            'display_order' => 1,
            'trial_days' => 7,
        ]);

        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner-trial@example.com',
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_SUPER_ADMIN,
            'is_enable_login' => 1,
            'created_by' => 0,
            'lang' => 'en',
        ]);

        $tenant = Tenant::create([
            'name' => 'Suspended Tenant',
            'slug' => 'suspended-tenant',
            'status' => 'active',
            'lifecycle_status' => 'trial_active',
            'owner_user_id' => $owner->id,
            'trial_starts_at' => now()->subDays(8),
            'trial_ends_at' => now()->subDay(),
        ]);

        $studio = Studio::create([
            'tenant_id' => $tenant->id,
            'name' => 'HQ',
            'created_by' => $owner->id,
        ]);

        $owner->forceFill([
            'tenant_id' => $tenant->id,
            'studio_id' => $studio->id,
        ])->save();

        $studioAdmin = User::create([
            'name' => 'Studio Admin',
            'email' => 'studioadmin-trial@example.com',
            'password' => Hash::make('1234'),
            'parent' => $owner->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $owner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $employee = User::create([
            'name' => 'Employee',
            'email' => 'employee-trial@example.com',
            'password' => Hash::make('1234'),
            'parent' => $studioAdmin->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 1,
            'created_by' => $owner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        TenantSubscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'trialing',
            'base_seat_limit_snapshot' => $plan->seat_limit,
            'base_storage_limit_bytes_snapshot' => $plan->storage_limit_bytes,
            'seat_top_up_snapshot' => 0,
            'storage_top_up_bytes_snapshot' => 0,
            'seat_limit_snapshot' => $plan->seat_limit,
            'storage_limit_bytes_snapshot' => $plan->storage_limit_bytes,
            'billing_cycle' => 'monthly',
            'provider' => 'manual',
            'provider_status' => 'trialing',
            'starts_at' => now()->subDays(8),
            'renews_at' => now()->addMonth(),
        ]);

        app(PermissionTableSeeder::class)->run();
        app(TenantSyncService::class)->sync($tenant);

        return [$tenant->fresh(), $owner->fresh(), $studioAdmin->fresh(), $employee->fresh(), $plan];
    }
}
