<?php

namespace App\Services;

use App\Models\SeatRequest;
use App\Models\Studio;
use App\Models\StudioManagerAllocation;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Models\User;

class TenantSyncService
{
    public function sync($tenant): ?Tenant
    {
        $tenant = $tenant instanceof Tenant ? $tenant : Tenant::find($tenant);

        if (!$tenant) {
            return null;
        }

        $this->syncMilestones($tenant);
        $this->syncLifecycleStatus($tenant);
        app(StorageUsageService::class)->syncUsage($tenant->id);

        return $tenant->fresh();
    }

    public function markPaymentPending(Tenant $tenant): Tenant
    {
        if (!in_array($tenant->lifecycle_status, ['active', 'cancelled'], true)) {
            $tenant->lifecycle_status = 'payment_pending';
            $tenant->save();
        }

        return $tenant;
    }

    public function markActivated(Tenant $tenant, $paidAt = null): Tenant
    {
        $paidAt = $paidAt ?: now();
        $tenant->lifecycle_status = 'active';
        $tenant->status = 'active';
        $tenant->activated_at = $tenant->activated_at ?: $paidAt;
        $tenant->first_paid_at = $tenant->first_paid_at ?: $paidAt;
        $tenant->first_payment_completed_at = $tenant->first_payment_completed_at ?: $paidAt;
        $tenant->suspended_at = null;
        $tenant->save();

        return $tenant;
    }

    public function syncMilestones(Tenant $tenant): void
    {
        $owner = $tenant->owner;
        $tenant->owner_created_at = $tenant->owner_created_at ?: $owner?->created_at;
        $tenant->first_studio_created_at = Studio::query()->where('tenant_id', $tenant->id)->min('created_at');
        $tenant->first_studio_manager_created_at = User::query()
            ->where('tenant_id', $tenant->id)
            ->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])
            ->min('created_at');
        $tenant->first_seat_allocation_completed_at = StudioManagerAllocation::query()
            ->where('tenant_id', $tenant->id)
            ->where('employee_limit', '>', 0)
            ->min('created_at');
        $tenant->first_payment_completed_at = SubscriptionTransaction::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'paid')
            ->min('paid_at');
        $tenant->first_paid_at = $tenant->first_paid_at ?: $tenant->first_payment_completed_at;
        $tenant->save();
    }

    public function syncLifecycleStatus(Tenant $tenant): void
    {
        if ($tenant->cancelled_at) {
            $tenant->lifecycle_status = 'cancelled';
        } elseif ($tenant->suspended_at) {
            $tenant->lifecycle_status = 'suspended';
        } elseif ($tenant->first_paid_at || optional(app(EntitlementService::class)->activeSubscription($tenant->id))->status === 'active') {
            $tenant->lifecycle_status = 'active';
        } elseif ($tenant->trial_ends_at && now()->greaterThan($tenant->trial_ends_at)) {
            $tenant->lifecycle_status = 'suspended';
            $tenant->suspended_at = $tenant->suspended_at ?: now();
        } elseif ($tenant->trial_starts_at || $tenant->trial_ends_at) {
            $tenant->lifecycle_status = 'trial_active';
        } elseif ($tenant->owner_user_id) {
            $tenant->lifecycle_status = 'draft';
        } else {
            $tenant->lifecycle_status = 'draft';
        }

        $tenant->save();
    }

    public function summaryDiagnostics(Tenant $tenant): array
    {
        $entitlements = app(EntitlementService::class);
        $storage = app(StorageUsageService::class)->summary($tenant->id);

        return [
            'pending_manager_requests' => SeatRequest::query()->where('tenant_id', $tenant->id)->where('status', 'pending')->count(),
            'failed_payments' => SubscriptionTransaction::query()->where('tenant_id', $tenant->id)->where('status', 'failed')->count(),
            'seat' => $entitlements->tenantSeatSummary($tenant->id),
            'users' => $entitlements->tenantUserSummary($tenant->id),
            'diagnostics' => $entitlements->tenantUserSyncDiagnostics($tenant->id),
            'storage' => $storage,
        ];
    }
}
