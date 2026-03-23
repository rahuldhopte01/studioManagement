<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Settings;
use App\Models\Tenant;
use App\Models\TopUpProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlatformOwnerSaasOpsTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_owner_can_update_platform_settings(): void
    {
        $platformOwner = $this->createPlatformOwner();

        $this->actingAs($platformOwner)
            ->put(route('platform.settings.update'), [
                'platform_stripe_key' => 'pk_test_123',
                'platform_stripe_secret' => 'sk_test_123',
                'platform_stripe_webhook_secret' => 'whsec_123',
                'platform_stripe_self_serve_enabled' => 1,
                'platform_default_trial_days' => 7,
                'platform_trial_warning_days' => 3,
                'platform_renewal_warning_days' => 5,
                'platform_support_contact_text' => 'Contact platform support.',
            ])
            ->assertRedirect(route('platform.settings.index'));

        $this->assertDatabaseHas('settings', [
            'name' => 'platform_stripe_key',
            'value' => 'pk_test_123',
            'created_by' => 0,
        ]);
        $this->assertDatabaseHas('settings', [
            'name' => 'platform_support_contact_text',
            'value' => 'Contact platform support.',
            'created_by' => 0,
        ]);
    }

    public function test_platform_owner_can_manage_top_up_products_and_open_platform_ops_pages(): void
    {
        $platformOwner = $this->createPlatformOwner();

        $this->actingAs($platformOwner)
            ->post(route('platform.top-up-products.store'), [
                'name' => 'Seat Pack 10',
                'type' => 'seat',
                'seat_quantity' => 10,
                'storage_gb' => 0,
                'price' => 39,
                'currency' => 'eur',
                'stripe_price_id' => 'price_seat_pack_10',
                'stripe_product_id' => 'prod_seat_pack_10',
                'display_order' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('platform.top-up-products.index'));

        $this->assertDatabaseHas('top_up_products', [
            'name' => 'Seat Pack 10',
            'type' => 'seat',
            'seat_quantity' => 10,
        ]);

        $this->actingAs($platformOwner)->get(route('platform.top-up-products.index'))->assertOk()->assertSee('Seat Pack 10');
        $this->actingAs($platformOwner)->get(route('platform.analytics.index'))->assertOk();
        $this->actingAs($platformOwner)->get(route('platform.billing.transactions'))->assertOk();
        $this->actingAs($platformOwner)->get(route('platform.billing.invoices'))->assertOk();
        $this->actingAs($platformOwner)->get(route('platform.billing.failed-payments'))->assertOk();
    }

    public function test_tenant_billing_readiness_uses_platform_stripe_settings(): void
    {
        $platformOwner = $this->createPlatformOwner();
        $owner = User::create([
            'name' => 'Tenant Owner',
            'email' => 'tenant-owner@example.com',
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
            'lifecycle_status' => 'trial_active',
        ]);

        $owner->forceFill([
            'tenant_id' => $tenant->id,
        ])->save();

        Plan::create([
            'name' => 'Starter 15',
            'seat_limit' => 15,
            'storage_limit_bytes' => 5 * 1024 * 1024 * 1024,
            'monthly_price' => 49,
            'trial_days' => 7,
            'stripe_price_id' => 'price_starter_15',
            'is_active' => true,
        ]);

        $this->actingAs($platformOwner)
            ->put(route('platform.settings.update'), [
                'platform_stripe_key' => 'pk_test_123',
                'platform_stripe_secret' => 'sk_test_123',
                'platform_stripe_webhook_secret' => 'whsec_123',
                'platform_stripe_self_serve_enabled' => 1,
                'platform_default_trial_days' => 7,
                'platform_trial_warning_days' => 3,
                'platform_renewal_warning_days' => 5,
                'platform_support_contact_text' => 'Contact platform support.',
            ]);

        $response = $this->actingAs($owner)->get(route('admin.billing.index'));

        $response->assertOk();
        $response->assertSee('Stripe self-serve ready');
        $response->assertSee('Self-serve checkout ready');
    }

    private function createPlatformOwner(): User
    {
        return User::create([
            'name' => 'Platform Owner',
            'email' => 'platform-owner-ops@example.com',
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_PLATFORM_OWNER,
            'is_enable_login' => 1,
            'created_by' => 0,
            'lang' => 'en',
        ]);
    }
}
