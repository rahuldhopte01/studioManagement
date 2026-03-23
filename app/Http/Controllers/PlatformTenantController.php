<?php

namespace App\Http\Controllers;

use App\Models\SeatRequest;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Services\TenantSyncService;
use Illuminate\Http\Request;

class PlatformTenantController extends Controller
{
    public function index()
    {
        $tenants = Tenant::query()
            ->with(['owner', 'activeSubscription.plan', 'storageUsageSnapshot'])
            ->orderBy('name')
            ->get();

        $tenantSummaries = [];
        foreach ($tenants as $tenant) {
            app(TenantSyncService::class)->sync($tenant);
            syncTenantStorageUsage($tenant->id);
            $currentSubscription = activeTenantSubscription($tenant->id);
            $syncDiagnostics = tenantUserSyncDiagnostics($tenant->id);
            $issueCount = $syncDiagnostics['users_missing_manager_assignment']
                + $syncDiagnostics['users_with_inactive_or_invalid_manager']
                + $syncDiagnostics['allocation_overflow_cases']
                + ($syncDiagnostics['seat_summary_mismatch'] ? 1 : 0);
            $tenantSummaries[$tenant->id] = [
                'seat' => tenantSeatSummary($tenant->id),
                'storage' => tenantStorageSummary($tenant->id),
                'user' => tenantUserSummary($tenant->id),
                'diagnostics' => $syncDiagnostics,
                'plan_name' => optional($currentSubscription?->plan)->name ?? __('No active plan'),
                'subscription_status' => $currentSubscription?->status ?? 'inactive',
                'lifecycle_status' => $tenant->lifecycle_status ?: 'draft',
                'issue_count' => $issueCount,
            ];
        }

        return view('platform.tenants.index', compact('tenants', 'tenantSummaries'));
    }

    public function show(Tenant $tenant)
    {
        app(TenantSyncService::class)->sync($tenant);
        syncTenantStorageUsage($tenant->id);
        $tenant->load(['owner', 'activeSubscription.plan', 'subscriptions.plan', 'studios', 'storageUsageSnapshot']);
        $currentSubscription = activeTenantSubscription($tenant->id);
        $seatSummary = tenantSeatSummary($tenant->id);
        $storageSummary = tenantStorageSummary($tenant->id);
        $userSummary = tenantUserSummary($tenant->id);
        $syncDiagnostics = tenantUserSyncDiagnostics($tenant->id);
        $trialEndsAt = $tenant->trial_ends_at;
        $trialDaysRemaining = $trialEndsAt ? now()->diffInDays($trialEndsAt, false) : null;
        $tenantUsers = $tenant->users()
            ->with(['studio', 'parentUser'])
            ->orderByRaw("CASE WHEN type = ? THEN 0 WHEN type = ? THEN 1 ELSE 2 END", ['super_admin', 'studio_admin'])
            ->orderBy('studio_id')
            ->orderBy('name')
            ->get();

        $paymentHistory = SubscriptionTransaction::query()
            ->with('plan')
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->get();

        $seatRequests = SeatRequest::query()
            ->with(['studioAdmin', 'requestedBy', 'reviewedBy'])
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->get();

        return view('platform.tenants.show', compact('tenant', 'currentSubscription', 'paymentHistory', 'seatRequests', 'seatSummary', 'storageSummary', 'tenantUsers', 'userSummary', 'syncDiagnostics', 'trialDaysRemaining'));
    }

    public function updateTrial(Request $request, Tenant $tenant, TenantSyncService $tenantSyncService)
    {
        $request->validate([
            'trial_ends_at' => 'required|date',
            'restart_trial' => 'nullable|boolean',
        ]);

        $trialEndsAt = \Illuminate\Support\Carbon::parse($request->trial_ends_at)->endOfDay();
        $restartTrial = $request->boolean('restart_trial');

        if ($restartTrial && $tenant->first_payment_completed_at) {
            return redirect()->back()->with('error', __('This tenant has already completed payment and cannot restart a trial.'));
        }

        if ($restartTrial) {
            $tenant->trial_starts_at = now();
        } elseif (!$tenant->trial_starts_at) {
            $tenant->trial_starts_at = now();
        }

        $tenant->trial_ends_at = $trialEndsAt;
        $tenant->suspended_at = $trialEndsAt->isFuture() ? null : $tenant->suspended_at;
        $tenant->status = 'active';
        $tenant->save();

        $tenantSyncService->sync($tenant);

        return redirect()->route('platform.tenants.show', $tenant)->with('success', __('Tenant trial window updated successfully.'));
    }

    public function reactivate(Tenant $tenant, TenantSyncService $tenantSyncService)
    {
        $subscription = activeTenantSubscription($tenant->id);
        $trialDays = max((int) optional($subscription?->plan)->trial_days, (int) (getPlatformSettings()['platform_default_trial_days'] ?? 7));

        if ($tenant->first_payment_completed_at) {
            $tenant->suspended_at = null;
            $tenant->status = 'active';
        } else {
            $tenant->trial_starts_at = now();
            $tenant->trial_ends_at = now()->addDays($trialDays);
            $tenant->suspended_at = null;
            $tenant->status = 'active';
        }

        $tenant->save();
        $tenantSyncService->sync($tenant);

        return redirect()->route('platform.tenants.show', $tenant)->with('success', __('Tenant access has been reactivated.'));
    }
}
