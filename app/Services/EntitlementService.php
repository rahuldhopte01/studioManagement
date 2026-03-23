<?php

namespace App\Services;

use App\Models\StudioManagerAllocation;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;

class EntitlementService
{
    public function activeSubscription($tenantId = null): ?TenantSubscription
    {
        $tenantId = $tenantId ?: currentTenantId();

        if (!$tenantId) {
            return null;
        }

        return TenantSubscription::query()
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['active', 'trialing'])
            ->latest('starts_at')
            ->latest('id')
            ->first();
    }

    public function seatConsumingRoleNames(): array
    {
        return [User::ROLE_STUDIO_ADMIN, 'agent', User::ROLE_EMPLOYEE, 'customer'];
    }

    public function roleConsumesSeat(?string $roleName): bool
    {
        return in_array($roleName, $this->seatConsumingRoleNames(), true);
    }

    public function userConsumesSeat(?User $user): bool
    {
        return $user
            && (int) $user->is_enable_login === 1
            && $this->roleConsumesSeat($user->type);
    }

    public function purchasedSeats($tenantId = null): int
    {
        return (int) optional($this->activeSubscription($tenantId))->seat_limit_snapshot;
    }

    public function purchasedStorageBytes($tenantId = null): int
    {
        return (int) optional($this->activeSubscription($tenantId))->storage_limit_bytes_snapshot;
    }

    public function baseSeats($tenantId = null): int
    {
        return (int) optional($this->activeSubscription($tenantId))->base_seat_limit_snapshot;
    }

    public function baseStorageBytes($tenantId = null): int
    {
        return (int) optional($this->activeSubscription($tenantId))->base_storage_limit_bytes_snapshot;
    }

    public function topUpSeats($tenantId = null): int
    {
        return (int) optional($this->activeSubscription($tenantId))->seat_top_up_snapshot;
    }

    public function topUpStorageBytes($tenantId = null): int
    {
        return (int) optional($this->activeSubscription($tenantId))->storage_top_up_bytes_snapshot;
    }

    public function usedSeats($tenantId = null, $excludeUserId = null): int
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return 0;
        }

        return User::query()
            ->where('tenant_id', $tenantId)
            ->where('is_enable_login', 1)
            ->whereIn('type', $this->seatConsumingRoleNames())
            ->when($excludeUserId, function ($query) use ($excludeUserId) {
                $query->where('id', '!=', $excludeUserId);
            })
            ->count();
    }

    public function activeEmployeeSeats($tenantId = null, $excludeUserId = null): int
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return 0;
        }

        return User::query()
            ->where('tenant_id', $tenantId)
            ->where('is_enable_login', 1)
            ->whereIn('type', [User::ROLE_EMPLOYEE, 'customer'])
            ->when($excludeUserId, function ($query) use ($excludeUserId) {
                $query->where('id', '!=', $excludeUserId);
            })
            ->count();
    }

    public function activeStudioAdminSeats($tenantId = null, $excludeUserId = null): int
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return 0;
        }

        return User::query()
            ->where('tenant_id', $tenantId)
            ->where('is_enable_login', 1)
            ->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])
            ->when($excludeUserId, function ($query) use ($excludeUserId) {
                $query->where('id', '!=', $excludeUserId);
            })
            ->count();
    }

    public function allocatedEmployeeSeats($tenantId = null, $excludeStudioAdminId = null): int
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return 0;
        }

        return (int) StudioManagerAllocation::query()
            ->where('tenant_id', $tenantId)
            ->whereHas('studioAdmin', function ($query) use ($tenantId) {
                $query->where('tenant_id', $tenantId)
                    ->where('is_enable_login', 1)
                    ->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent']);
            })
            ->when($excludeStudioAdminId, function ($query) use ($excludeStudioAdminId) {
                $query->where('studio_admin_user_id', '!=', $excludeStudioAdminId);
            })
            ->sum('employee_limit');
    }

    public function availableSeats($tenantId = null): int
    {
        return max($this->purchasedSeats($tenantId) - $this->usedSeats($tenantId), 0);
    }

    public function allocatableEmployeeSeats($tenantId = null, $excludeStudioAdminId = null): int
    {
        $tenantId = $tenantId ?: currentTenantId();

        return max(
            $this->purchasedSeats($tenantId)
            - $this->activeStudioAdminSeats($tenantId, $excludeStudioAdminId)
            - $this->allocatedEmployeeSeats($tenantId, $excludeStudioAdminId),
            0
        );
    }

    public function managerAllocation($studioAdminUserId = null): ?StudioManagerAllocation
    {
        $studioAdminUserId = $studioAdminUserId ?: auth()->id();

        if (!$studioAdminUserId) {
            return null;
        }

        return StudioManagerAllocation::query()
            ->where('studio_admin_user_id', $studioAdminUserId)
            ->first();
    }

    public function managerEmployeeLimit($studioAdminUserId = null): int
    {
        return (int) optional($this->managerAllocation($studioAdminUserId))->employee_limit;
    }

    public function managerUsedEmployeeSeats($studioAdminUserId = null, $excludeUserId = null): int
    {
        $studioAdminUserId = $studioAdminUserId ?: auth()->id();
        $studioAdmin = $studioAdminUserId ? User::find($studioAdminUserId) : null;

        if (!$studioAdmin) {
            return 0;
        }

        return User::query()
            ->where('parent', $studioAdminUserId)
            ->where('tenant_id', $studioAdmin->tenant_id)
            ->where('is_enable_login', 1)
            ->whereIn('type', [User::ROLE_EMPLOYEE, 'customer'])
            ->when($excludeUserId, function ($query) use ($excludeUserId) {
                $query->where('id', '!=', $excludeUserId);
            })
            ->count();
    }

    public function managerAvailableEmployeeSlots($studioAdminUserId = null): int
    {
        return max($this->managerEmployeeLimit($studioAdminUserId) - $this->managerUsedEmployeeSeats($studioAdminUserId), 0);
    }

    public function tenantCanConsumeSeat($tenantId = null, $additionalSeats = 1, $excludeUserId = null): bool
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return true;
        }

        return $this->usedSeats($tenantId, $excludeUserId) + $additionalSeats <= $this->purchasedSeats($tenantId);
    }

    public function tenantCanAllocateEmployeeSeats($tenantId = null, $requestedSeats = 0, $excludeStudioAdminId = null): bool
    {
        $tenantId = $tenantId ?: currentTenantId();
        if (!$tenantId) {
            return true;
        }

        return $this->allocatableEmployeeSeats($tenantId, $excludeStudioAdminId) >= $requestedSeats;
    }

    public function managerCanCreateEmployee($studioAdminUserId = null, $additionalSeats = 1, $excludeUserId = null): bool
    {
        $studioAdminUserId = $studioAdminUserId ?: auth()->id();
        $user = $studioAdminUserId ? User::find($studioAdminUserId) : null;

        if (!$user || !$user->isStudioAdmin()) {
            return false;
        }

        return $this->managerUsedEmployeeSeats($studioAdminUserId, $excludeUserId) + $additionalSeats <= $this->managerEmployeeLimit($studioAdminUserId)
            && $this->tenantCanConsumeSeat($user->tenant_id, $additionalSeats, $excludeUserId);
    }

    public function tenantSeatSummary($tenantId = null): array
    {
        $tenantId = $tenantId ?: currentTenantId();

        $purchased = $this->purchasedSeats($tenantId);
        $managerSeats = $this->activeStudioAdminSeats($tenantId);
        $employeeSeats = $this->activeEmployeeSeats($tenantId);
        $used = $managerSeats + $employeeSeats;
        $allocatedEmployeeSeats = $this->allocatedEmployeeSeats($tenantId);

        return [
            'purchased' => $purchased,
            'purchased_base' => $this->baseSeats($tenantId),
            'purchased_top_up' => $this->topUpSeats($tenantId),
            'used' => $used,
            'available' => max($purchased - $used, 0),
            'manager_seats_used' => $managerSeats,
            'employee_seats_used' => $employeeSeats,
            'allocated_employee_seats' => $allocatedEmployeeSeats,
            'allocatable_employee_seats' => max($purchased - $managerSeats - $allocatedEmployeeSeats, 0),
            'mismatch' => $used !== $this->usedSeats($tenantId),
        ];
    }

    public function tenantUserSummary($tenantId = null): array
    {
        $tenantId = $tenantId ?: currentTenantId();

        if (!$tenantId) {
            return [
                'all_users' => 0,
                'licensed_active_users' => 0,
                'disabled_or_unlicensed_users' => 0,
                'studio_admin_users' => 0,
                'employee_users' => 0,
            ];
        }

        $users = User::query()
            ->where('tenant_id', $tenantId)
            ->get(['id', 'type', 'is_enable_login']);

        $licensedActive = $users->filter(fn (User $user) => $this->userConsumesSeat($user))->count();
        $studioAdmins = $users->filter(fn (User $user) => $user->isStudioAdmin())->count();
        $employees = $users->filter(fn (User $user) => $user->isEmployee())->count();

        return [
            'all_users' => $users->count(),
            'licensed_active_users' => $licensedActive,
            'disabled_or_unlicensed_users' => max($users->count() - $licensedActive, 0),
            'studio_admin_users' => $studioAdmins,
            'employee_users' => $employees,
        ];
    }

    public function tenantUserSyncDiagnostics($tenantId = null): array
    {
        $tenantId = $tenantId ?: currentTenantId();
        $ownershipService = app(TenantUserOwnershipService::class);

        if (!$tenantId) {
            return [
                'users_missing_manager_assignment' => 0,
                'users_with_inactive_or_invalid_manager' => 0,
                'allocation_overflow_cases' => 0,
                'seat_summary_mismatch' => false,
            ];
        }

        $employees = User::query()
            ->with('parentUser')
            ->where('tenant_id', $tenantId)
            ->whereIn('type', [User::ROLE_EMPLOYEE, 'customer'])
            ->get();

        $missingManagerAssignment = 0;
        $inactiveOrInvalidManager = 0;

        foreach ($employees as $employee) {
            if (!$employee->parentUser) {
                $missingManagerAssignment++;
                continue;
            }

            if (!$ownershipService->hasValidManagerOwner($employee, $employee->parentUser)) {
                $inactiveOrInvalidManager++;
            }
        }

        $allocationOverflowCases = StudioManagerAllocation::query()
            ->where('tenant_id', $tenantId)
            ->get()
            ->filter(function ($allocation) {
                return $this->managerUsedEmployeeSeats($allocation->studio_admin_user_id) > (int) $allocation->employee_limit;
            })
            ->count();

        $seatSummary = $this->tenantSeatSummary($tenantId);

        return [
            'users_missing_manager_assignment' => $missingManagerAssignment,
            'users_with_inactive_or_invalid_manager' => $inactiveOrInvalidManager,
            'allocation_overflow_cases' => $allocationOverflowCases,
            'seat_summary_mismatch' => (bool) $seatSummary['mismatch'],
        ];
    }

    public function tenantSummary($tenantId = null): array
    {
        $tenantId = $tenantId ?: currentTenantId();
        $storage = app(StorageUsageService::class)->summary($tenantId);
        $seat = $this->tenantSeatSummary($tenantId);
        $users = $this->tenantUserSummary($tenantId);
        $diagnostics = $this->tenantUserSyncDiagnostics($tenantId);

        return compact('seat', 'storage', 'users', 'diagnostics');
    }

    public function currentPlanName($tenantId = null): string
    {
        return optional($this->activeSubscription($tenantId)?->plan)->name ?: __('No active plan');
    }
}
