<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\SeatRequest;
use App\Models\StudioManagerAllocation;
use App\Models\SubscriptionRequest;
use App\Models\SubscriptionTransaction;
use App\Models\TopUpProduct;
use App\Services\StripeBillingService;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403, 'Permission Denied.');

        $tenant = currentTenant();
        syncTenantStorageUsage($tenant?->id);
        $plans = Plan::query()->where('is_active', true)->orderBy('display_order')->get();
        $topUpProducts = TopUpProduct::query()->where('is_active', true)->orderBy('display_order')->get();
        $subscription = activeTenantSubscription($tenant?->id);
        $seatSummary = tenantSeatSummary($tenant?->id);
        $storageSummary = tenantStorageSummary($tenant?->id);
        $userSummary = tenantUserSummary($tenant?->id);
        $syncDiagnostics = tenantUserSyncDiagnostics($tenant?->id);
        $stripeConfigured = platformStripeConfigured();
        $subscriptionState = [
            'lifecycle_status' => $tenant?->lifecycle_status ?? 'draft',
            'subscription_status' => $subscription?->status ?? 'inactive',
            'provider_status' => $subscription?->provider_status ?: __('Not connected'),
            'renews_at' => $subscription?->renews_at,
            'trial_ends_at' => $tenant?->trial_ends_at,
            'first_paid_at' => $tenant?->first_paid_at,
            'self_serve_ready' => $stripeConfigured,
        ];
        $allocationRows = StudioManagerAllocation::query()->with('studioAdmin')->where('tenant_id', $tenant?->id)->get();
        $pendingSeatRequests = SeatRequest::query()
            ->with(['studioAdmin', 'requestedBy'])
            ->where('tenant_id', $tenant?->id)
            ->where('status', 'pending')
            ->latest()
            ->get();
        $transactions = SubscriptionTransaction::query()
            ->with('plan')
            ->where('tenant_id', $tenant?->id)
            ->latest()
            ->limit(20)
            ->get();
        $invoices = Invoice::query()
            ->with('items')
            ->where('tenant_id', $tenant?->id)
            ->latest('issued_at')
            ->latest()
            ->limit(20)
            ->get();

        return view('admin.billing.index', compact('tenant', 'plans', 'topUpProducts', 'subscription', 'allocationRows', 'pendingSeatRequests', 'transactions', 'invoices', 'seatSummary', 'storageSummary', 'userSummary', 'syncDiagnostics', 'stripeConfigured', 'subscriptionState'));
    }

    public function checkout(Request $request, StripeBillingService $stripeBillingService)
    {
        abort_unless(auth()->user()->isSuperAdmin(), 403, 'Permission Denied.');

        $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'seat_request_id' => 'nullable|exists:seat_requests,id',
        ]);

        $plan = Plan::findOrFail($request->plan_id);
        $tenant = currentTenant();

        if (!$tenant) {
            return redirect()->back()->with('error', __('Tenant is not configured.'));
        }

        if (!platformStripeConfigured() || empty($plan->stripe_price_id)) {
            return redirect()->back()->with('error', __('Stripe billing is not configured for this plan yet.'));
        }

        $subscriptionRequest = SubscriptionRequest::create([
            'tenant_id' => $tenant->id,
            'requested_by_user_id' => auth()->id(),
            'current_plan_id' => optional(activeTenantSubscription($tenant->id))->plan_id,
            'requested_plan_id' => $plan->id,
            'seat_request_id' => $request->seat_request_id,
            'status' => 'pending_checkout',
            'provider' => 'stripe',
            'notes' => $request->seat_request_id ? 'Upgrade initiated from seat request.' : 'Plan purchase initiated by tenant owner.',
        ]);

        $checkoutSession = $stripeBillingService->createCheckoutSession($tenant, $plan, $subscriptionRequest);

        $subscriptionRequest->provider_checkout_id = $checkoutSession->id;
        $subscriptionRequest->save();

        return redirect()->away($checkoutSession->url);
    }
}
