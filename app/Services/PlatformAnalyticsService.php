<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Plan;
use App\Models\SeatRequest;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Models\TopUpProduct;
use Illuminate\Support\Carbon;

class PlatformAnalyticsService
{
    public function snapshot(): array
    {
        $tenants = Tenant::query()
            ->with(['owner', 'activeSubscription.plan', 'storageUsageSnapshot'])
            ->orderBy('name')
            ->get();

        $tenantSummaries = [];
        $totals = [
            'purchased_seats' => 0,
            'used_seats' => 0,
            'allocated_employee_seats' => 0,
            'available_seats' => 0,
            'purchased_storage_bytes' => 0,
            'used_storage_bytes' => 0,
            'mrr_estimate' => 0,
        ];
        $lifecycleCounts = [
            'draft' => 0,
            'trial_active' => 0,
            'payment_pending' => 0,
            'active' => 0,
            'past_due' => 0,
            'suspended' => 0,
            'cancelled' => 0,
        ];
        $expiringTrials = 0;
        $expiringRenewals = 0;
        $syncIssueTenants = 0;
        $onboardingCounts = [
            'owner_created' => 0,
            'first_studio_created' => 0,
            'first_studio_manager_created' => 0,
            'first_seat_allocation_completed' => 0,
            'first_payment_completed' => 0,
        ];
        $planMix = [];

        foreach ($tenants as $tenant) {
            syncTenantStorageUsage($tenant->id);

            $seatSummary = tenantSeatSummary($tenant->id);
            $storageSummary = tenantStorageSummary($tenant->id);
            $pendingSeatRequestCount = $tenant->seatRequests()->where('status', 'pending')->count();
            $userSummary = tenantUserSummary($tenant->id);
            $syncDiagnostics = tenantUserSyncDiagnostics($tenant->id);
            $currentSubscription = activeTenantSubscription($tenant->id);
            $lifecycleStatus = $tenant->lifecycle_status ?: 'draft';
            $issueCount = $syncDiagnostics['users_missing_manager_assignment']
                + $syncDiagnostics['users_with_inactive_or_invalid_manager']
                + $syncDiagnostics['allocation_overflow_cases']
                + ($syncDiagnostics['seat_summary_mismatch'] ? 1 : 0);

            $tenantSummaries[$tenant->id] = [
                'seat' => $seatSummary,
                'storage' => $storageSummary,
                'user' => $userSummary,
                'diagnostics' => $syncDiagnostics,
                'pending_seat_request_count' => $pendingSeatRequestCount,
                'subscription' => $currentSubscription,
                'plan_name' => optional($currentSubscription?->plan)->name ?? __('No active plan'),
                'subscription_status' => $currentSubscription?->status ?? 'inactive',
                'lifecycle_status' => $lifecycleStatus,
                'renews_at' => optional($currentSubscription)->renews_at,
                'trial_ends_at' => $tenant->trial_ends_at,
                'issue_count' => $issueCount,
            ];

            $totals['purchased_seats'] += $seatSummary['purchased'];
            $totals['used_seats'] += $seatSummary['used'];
            $totals['allocated_employee_seats'] += $seatSummary['allocated_employee_seats'];
            $totals['available_seats'] += $seatSummary['available'];
            $totals['purchased_storage_bytes'] += $storageSummary['purchased_bytes'];
            $totals['used_storage_bytes'] += $storageSummary['used_bytes'];
            $totals['mrr_estimate'] += (float) optional($currentSubscription?->plan)->monthly_price;

            if (array_key_exists($lifecycleStatus, $lifecycleCounts)) {
                $lifecycleCounts[$lifecycleStatus]++;
            }

            if ($lifecycleStatus === 'trial_active' && $tenant->trial_ends_at && $tenant->trial_ends_at->between(now(), now()->addDays(7))) {
                $expiringTrials++;
            }

            if ($currentSubscription?->renews_at && $currentSubscription->renews_at->between(now(), now()->addDays(7))) {
                $expiringRenewals++;
            }

            if ($issueCount > 0) {
                $syncIssueTenants++;
            }

            if ($tenant->owner_created_at) {
                $onboardingCounts['owner_created']++;
            }

            if ($tenant->first_studio_created_at) {
                $onboardingCounts['first_studio_created']++;
            }

            if ($tenant->first_studio_manager_created_at) {
                $onboardingCounts['first_studio_manager_created']++;
            }

            if ($tenant->first_seat_allocation_completed_at) {
                $onboardingCounts['first_seat_allocation_completed']++;
            }

            if ($tenant->first_payment_completed_at) {
                $onboardingCounts['first_payment_completed']++;
            }

            $planName = optional($currentSubscription?->plan)->name ?: __('No active plan');
            $planMix[$planName] = ($planMix[$planName] ?? 0) + 1;
        }

        arsort($planMix);

        $catalog = [
            'plans' => Plan::query()->orderBy('display_order')->orderBy('id')->get(),
            'top_ups' => TopUpProduct::query()->orderBy('display_order')->orderBy('id')->get(),
        ];

        $metrics = [
            'tenant_count' => $tenants->count(),
            'active_subscriptions' => $tenants->filter(fn ($tenant) => optional($tenant->activeSubscription)->status === 'active')->count(),
            'trialing_subscriptions' => $tenants->filter(fn ($tenant) => optional(activeTenantSubscription($tenant->id))->status === 'trialing')->count(),
            'pending_billing_events' => SubscriptionTransaction::query()->where('status', 'pending')->count(),
            'failed_payments' => SubscriptionTransaction::query()->where('status', 'failed')->count(),
            'pending_manager_requests' => SeatRequest::query()->where('status', 'pending')->count(),
            'plan_count' => Plan::query()->where('is_active', true)->count(),
            'top_up_count' => TopUpProduct::query()->where('is_active', true)->count(),
            'checkout_ready_plans' => Plan::query()->get()->filter(fn ($plan) => planCheckoutReady($plan))->count(),
            'checkout_ready_top_ups' => TopUpProduct::query()->get()->filter(fn ($product) => topUpProductCheckoutReady($product))->count(),
            'used_seats' => $totals['used_seats'],
            'purchased_seats' => $totals['purchased_seats'],
            'allocated_employee_seats' => $totals['allocated_employee_seats'],
            'available_seats' => $totals['available_seats'],
            'used_storage_bytes' => $totals['used_storage_bytes'],
            'purchased_storage_bytes' => $totals['purchased_storage_bytes'],
            'used_storage_gb' => round($totals['used_storage_bytes'] / 1073741824, 2),
            'purchased_storage_gb' => round($totals['purchased_storage_bytes'] / 1073741824, 2),
            'mrr_estimate' => round($totals['mrr_estimate'], 2),
            'lifecycle' => $lifecycleCounts,
            'expiring_trials' => $expiringTrials,
            'expiring_renewals' => $expiringRenewals,
            'sync_issue_tenants' => $syncIssueTenants,
            'open_invoices' => Invoice::query()->whereIn('status', ['draft', 'issued', 'overdue'])->count(),
            'paid_invoices' => Invoice::query()->where('status', 'paid')->count(),
            'billed_revenue_total' => round((float) SubscriptionTransaction::query()->where('status', 'paid')->sum('amount'), 2),
            'payment_pending_tenants' => $lifecycleCounts['payment_pending'],
            'past_due_tenants' => $lifecycleCounts['past_due'],
            'suspended_tenants' => $lifecycleCounts['suspended'],
            'cancelled_tenants' => $lifecycleCounts['cancelled'],
            'trial_conversion_count' => $onboardingCounts['first_payment_completed'],
            'stripe_configured' => platformStripeConfigured(),
            'self_serve_enabled' => platformStripeSettings()['self_serve_enabled'],
        ];

        $recentTransactions = SubscriptionTransaction::query()
            ->with(['tenant', 'plan', 'topUpProduct'])
            ->latest()
            ->limit(10)
            ->get();

        $recentInvoices = Invoice::query()
            ->with(['tenant', 'subscription.plan'])
            ->latest('issued_at')
            ->latest()
            ->limit(10)
            ->get();

        $recentSeatRequests = SeatRequest::query()
            ->with(['tenant', 'studioAdmin'])
            ->latest()
            ->limit(10)
            ->get();

        $recentLifecycleChanges = Tenant::query()
            ->with('owner')
            ->latest('updated_at')
            ->limit(10)
            ->get();

        $topUpMix = SubscriptionTransaction::query()
            ->with('topUpProduct')
            ->where('status', 'paid')
            ->whereNotNull('top_up_product_id')
            ->get()
            ->groupBy(fn ($transaction) => optional($transaction->topUpProduct)->name ?: __('Unknown top-up'))
            ->map(fn ($group) => $group->count())
            ->sortDesc()
            ->toArray();

        $revenueByMonth = collect(range(5, 0))
            ->mapWithKeys(function ($offset) {
                $month = Carbon::now()->subMonths($offset)->startOfMonth();
                $label = $month->format('M Y');
                $amount = (float) SubscriptionTransaction::query()
                    ->where('status', 'paid')
                    ->whereBetween('paid_at', [$month, $month->copy()->endOfMonth()])
                    ->sum('amount');

                return [$label => round($amount, 2)];
            })
            ->merge([
                now()->startOfMonth()->format('M Y') => round((float) SubscriptionTransaction::query()
                    ->where('status', 'paid')
                    ->whereBetween('paid_at', [now()->startOfMonth(), now()->copy()->endOfMonth()])
                    ->sum('amount'), 2),
            ])
            ->toArray();

        return compact(
            'tenants',
            'tenantSummaries',
            'metrics',
            'recentTransactions',
            'recentInvoices',
            'recentSeatRequests',
            'onboardingCounts',
            'planMix',
            'catalog',
            'recentLifecycleChanges',
            'topUpMix',
            'revenueByMonth'
        );
    }
}
