<?php

namespace App\Services;

use App\Models\EntitlementLedger;
use App\Models\Plan;
use App\Models\SeatRequest;
use App\Models\StorageUsageSnapshot;
use App\Models\StudioManagerAllocation;
use App\Models\SubscriptionRequest;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Stripe\Checkout\Session;

class TenantSubscriptionService
{
    public function __construct(protected NotificationCenterService $notificationCenter)
    {
    }

    public function fulfillCheckout(Session $session): ?TenantSubscription
    {
        $metadata = $session->metadata ?: [];
        $tenant = Tenant::find($metadata['tenant_id'] ?? null);
        $plan = Plan::find($metadata['plan_id'] ?? null);

        if (!$tenant || !$plan) {
            return null;
        }

        return DB::transaction(function () use ($session, $tenant, $plan, $metadata) {
            $subscriptionRequest = null;
            if (!empty($metadata['subscription_request_id'])) {
                $subscriptionRequest = SubscriptionRequest::find($metadata['subscription_request_id']);
            }

            $transaction = SubscriptionTransaction::updateOrCreate(
                ['provider_checkout_id' => $session->id],
                [
                    'tenant_id' => $tenant->id,
                    'plan_id' => $plan->id,
                    'subscription_request_id' => optional($subscriptionRequest)->id,
                    'provider' => 'stripe',
                    'provider_payment_id' => $session->payment_intent ?: $session->subscription,
                    'status' => 'paid',
                    'currency' => strtoupper($session->currency ?: 'EUR'),
                    'amount' => ($session->amount_total ?? 0) / 100,
                    'payload' => $session->toArray(),
                    'paid_at' => now(),
                ]
            );

            TenantSubscription::query()
                ->where('tenant_id', $tenant->id)
                ->whereIn('status', ['active', 'trialing'])
                ->update(['status' => 'superseded', 'updated_at' => now()]);

            $subscription = TenantSubscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'seat_limit_snapshot' => $plan->seat_limit,
                'storage_limit_bytes_snapshot' => $plan->storage_limit_bytes,
                'provider' => 'stripe',
                'provider_customer_id' => $session->customer,
                'provider_subscription_id' => $session->subscription,
                'starts_at' => now(),
                'renews_at' => now()->addMonth(),
            ]);

            EntitlementLedger::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'tenant_subscription_id' => $subscription->id,
                'subscription_transaction_id' => $transaction->id,
                'event_type' => 'subscription_checkout_completed',
                'seat_delta' => $plan->seat_limit,
                'storage_delta_bytes' => $plan->storage_limit_bytes,
                'meta' => [
                    'checkout_session_id' => $session->id,
                    'provider_subscription_id' => $session->subscription,
                ],
            ]);

            StorageUsageSnapshot::firstOrCreate(
                ['tenant_id' => $tenant->id],
                ['used_bytes' => 0, 'synced_at' => now()]
            );

            if ($subscriptionRequest) {
                $subscriptionRequest->status = 'completed';
                $subscriptionRequest->completed_at = now();
                $subscriptionRequest->provider_checkout_id = $session->id;
                $subscriptionRequest->save();
            }

            if (!empty($metadata['seat_request_id'])) {
                $this->autoApproveSeatRequest((int) $metadata['seat_request_id'], $tenant, optional($tenant->owner)->id);
            }

            $this->notificationCenter->notifyBillingCheckoutPaid($tenant, $subscription->loadMissing('plan'), $transaction);

            return $subscription;
        });
    }

    public function recordCheckoutFailure(array $payload): void
    {
        $tenantId = data_get($payload, 'metadata.tenant_id');
        $planId = data_get($payload, 'metadata.plan_id');
        $requestId = data_get($payload, 'metadata.subscription_request_id');

        if (!$tenantId) {
            return;
        }

        SubscriptionTransaction::create([
            'tenant_id' => $tenantId,
            'plan_id' => $planId,
            'subscription_request_id' => $requestId,
            'provider' => 'stripe',
            'provider_payment_id' => data_get($payload, 'payment_intent'),
            'provider_checkout_id' => data_get($payload, 'id'),
            'status' => 'failed',
            'currency' => strtoupper(data_get($payload, 'currency', 'EUR')),
            'amount' => ((int) data_get($payload, 'amount_total', 0)) / 100,
            'payload' => $payload,
        ]);

        $this->notificationCenter->notifyBillingCheckoutFailed(Tenant::find($tenantId), $payload);
    }

    private function autoApproveSeatRequest(int $seatRequestId, Tenant $tenant, ?int $reviewerId = null): void
    {
        $seatRequest = SeatRequest::find($seatRequestId);
        if (!$seatRequest || $seatRequest->status !== 'pending') {
            return;
        }

        $manager = User::find($seatRequest->studio_admin_user_id);
        if (!$manager) {
            return;
        }

        $allocation = StudioManagerAllocation::firstOrCreate(
            [
                'tenant_id' => $tenant->id,
                'studio_admin_user_id' => $manager->id,
            ],
            [
                'employee_limit' => 0,
                'allocated_by_user_id' => $reviewerId,
            ]
        );

        if (!tenantCanAllocateEmployeeSeats($tenant->id, $seatRequest->requested_employee_seats, $manager->id)) {
            return;
        }

        $allocation->employee_limit += $seatRequest->requested_employee_seats;
        $allocation->allocated_by_user_id = $reviewerId;
        $allocation->save();

        $seatRequest->status = 'approved';
        $seatRequest->reviewed_by_user_id = $reviewerId;
        $seatRequest->reviewed_at = now();
        $seatRequest->review_notes = trim(($seatRequest->review_notes ? $seatRequest->review_notes . "\n" : '') . 'Approved automatically after subscription checkout.');
        $seatRequest->save();

        $this->notificationCenter->notifySeatRequestApproved($seatRequest);
    }
}
