<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Studio;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformOwnerAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_owner_logs_in_and_lands_on_platform_dashboard(): void
    {
        $platformOwner = User::create([
            'name' => 'Platform Owner',
            'email' => 'platformowner-test@example.com',
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_PLATFORM_OWNER,
            'is_enable_login' => 1,
            'created_by' => 0,
            'lang' => 'en',
        ]);

        $this->post(route('login'), [
            'email' => $platformOwner->email,
            'password' => '1234',
        ])->assertRedirect(route('platform.dashboard'));

        auth()->logout();

        $this->actingAs($platformOwner)
            ->get(route('home'))
            ->assertRedirect(route('platform.dashboard'));

        $this->actingAs($platformOwner)
            ->get(route('platform.dashboard'))
            ->assertOk();
    }

    public function test_non_platform_users_cannot_open_platform_dashboard(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'platform-access-admin@example.com',
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_SUPER_ADMIN,
            'is_enable_login' => 1,
            'created_by' => 0,
            'lang' => 'en',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('platform.dashboard'))
            ->assertForbidden();
    }

    public function test_platform_owner_can_view_tenant_user_roster_and_license_labels(): void
    {
        $platformOwner = User::create([
            'name' => 'Platform Owner',
            'email' => 'platformowner-roster@example.com',
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_PLATFORM_OWNER,
            'is_enable_login' => 1,
            'created_by' => 0,
            'lang' => 'en',
        ]);

        $owner = User::create([
            'name' => 'Tenant Owner',
            'email' => 'tenant.owner@example.com',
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

        $owner->forceFill([
            'tenant_id' => $tenant->id,
            'studio_id' => $studio->id,
        ])->save();

        $manager = User::create([
            'name' => 'Studio Admin',
            'email' => 'platform.roster.manager@example.com',
            'password' => Hash::make('1234'),
            'parent' => $owner->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $owner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        User::create([
            'name' => 'Roster Employee',
            'email' => 'platform.roster.employee@example.com',
            'password' => Hash::make('1234'),
            'parent' => $manager->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 0,
            'created_by' => $owner->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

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

        $this->actingAs($platformOwner)
            ->get(route('platform.tenants.show', $tenant))
            ->assertOk()
            ->assertSee('Tenant Users')
            ->assertSee('tenant.owner@example.com')
            ->assertSee('platform.roster.manager@example.com')
            ->assertSee('platform.roster.employee@example.com')
            ->assertSee('Consumes Seat')
            ->assertSee('Disabled / No Login');
    }
}
