<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\SeatRequest;
use App\Models\StudioManagerAllocation;
use App\Models\SubscriptionRequest;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Services\TenantSubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Stripe\Checkout\Session;
use Tests\TestCase;

class SaasSubscriptionFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_completion_activates_subscription_and_auto_approves_linked_seat_request(): void
    {
        [$tenant, $owner, $studioAdmin] = $this->seedTenantUsers();

        $starterPlan = Plan::create([
            'name' => 'Starter 15',
            'seat_limit' => 15,
            'storage_limit_bytes' => 10 * 1024 * 1024 * 1024,
            'monthly_price' => 49,
            'stripe_price_id' => 'price_starter',
            'is_active' => true,
        ]);

        $growthPlan = Plan::create([
            'name' => 'Growth 50',
            'seat_limit' => 50,
            'storage_limit_bytes' => 50 * 1024 * 1024 * 1024,
            'monthly_price' => 149,
            'stripe_price_id' => 'price_growth',
            'is_active' => true,
        ]);

        $oldSubscription = TenantSubscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $starterPlan->id,
            'status' => 'active',
            'seat_limit_snapshot' => $starterPlan->seat_limit,
            'storage_limit_bytes_snapshot' => $starterPlan->storage_limit_bytes,
            'provider' => 'stripe',
            'starts_at' => now()->subMonth(),
            'renews_at' => now(),
        ]);

        $allocation = StudioManagerAllocation::create([
            'tenant_id' => $tenant->id,
            'studio_admin_user_id' => $studioAdmin->id,
            'employee_limit' => 0,
            'allocated_by_user_id' => $owner->id,
        ]);

        $seatRequest = SeatRequest::create([
            'tenant_id' => $tenant->id,
            'studio_admin_user_id' => $studioAdmin->id,
            'requested_by_user_id' => $studioAdmin->id,
            'requested_employee_seats' => 5,
            'status' => 'pending',
            'reason' => 'Need more trainers.',
        ]);

        $subscriptionRequest = SubscriptionRequest::create([
            'tenant_id' => $tenant->id,
            'requested_by_user_id' => $owner->id,
            'current_plan_id' => $starterPlan->id,
            'requested_plan_id' => $growthPlan->id,
            'seat_request_id' => $seatRequest->id,
            'status' => 'pending_checkout',
            'provider' => 'stripe',
        ]);

        $session = Session::constructFrom([
            'id' => 'cs_test_checkout_123',
            'customer' => 'cus_123',
            'subscription' => 'sub_123',
            'payment_intent' => 'pi_123',
            'currency' => 'eur',
            'amount_total' => 14900,
            'metadata' => [
                'tenant_id' => (string) $tenant->id,
                'plan_id' => (string) $growthPlan->id,
                'subscription_request_id' => (string) $subscriptionRequest->id,
                'seat_request_id' => (string) $seatRequest->id,
            ],
        ]);

        $subscription = app(TenantSubscriptionService::class)->fulfillCheckout($session);

        $this->assertNotNull($subscription);
        $this->assertSame($tenant->id, (int) $subscription->tenant_id);
        $this->assertSame($growthPlan->id, (int) $subscription->plan_id);
        $this->assertSame('active', $subscription->status);
        $this->assertSame($growthPlan->seat_limit, (int) $subscription->seat_limit_snapshot);

        $this->assertSame('superseded', $oldSubscription->fresh()->status);
        $this->assertDatabaseHas('subscription_transactions', [
            'tenant_id' => $tenant->id,
            'plan_id' => $growthPlan->id,
            'provider_checkout_id' => 'cs_test_checkout_123',
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('entitlement_ledgers', [
            'tenant_id' => $tenant->id,
            'plan_id' => $growthPlan->id,
            'event_type' => 'subscription_checkout_completed',
            'seat_delta' => $growthPlan->seat_limit,
        ]);
        $this->assertDatabaseHas('storage_usage_snapshots', [
            'tenant_id' => $tenant->id,
            'used_bytes' => 0,
        ]);

        $subscriptionRequest->refresh();
        $seatRequest->refresh();
        $allocation->refresh();

        $this->assertSame('completed', $subscriptionRequest->status);
        $this->assertNotNull($subscriptionRequest->completed_at);
        $this->assertSame('approved', $seatRequest->status);
        $this->assertSame(5, (int) $allocation->employee_limit);
    }

    private function seedTenantUsers(): array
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

        $owner->tenant_id = $tenant->id;
        $owner->save();

        $studioAdmin = User::create([
            'name' => 'Studio Admin',
            'email' => 'manager@example.com',
            'password' => Hash::make('1234'),
            'parent' => $owner->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $owner->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        return [$tenant, $owner, $studioAdmin];
    }
}
