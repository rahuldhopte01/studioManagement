<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Collection;

class TenantUserOwnershipService
{
    public function resolveDefaultStudioManager(int $studioId, ?int $tenantId = null, ?int $excludeUserId = null): ?User
    {
        if (!$studioId) {
            return null;
        }

        return User::query()
            ->where('studio_id', $studioId)
            ->when($tenantId, function ($query) use ($tenantId) {
                $query->where('tenant_id', $tenantId);
            })
            ->where('is_enable_login', 1)
            ->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])
            ->when($excludeUserId, function ($query) use ($excludeUserId) {
                $query->where('id', '!=', $excludeUserId);
            })
            ->orderBy('id')
            ->first();
    }

    public function hasValidManagerOwner(User $employee, ?User $manager = null): bool
    {
        if (!$employee->isEmployee()) {
            return true;
        }

        $manager = $manager ?: $employee->parentUser;

        if (!$manager) {
            return false;
        }

        return $manager->tenant_id === $employee->tenant_id
            && $manager->studio_id === $employee->studio_id
            && $manager->is_enable_login == 1
            && $manager->isStudioAdmin();
    }

    public function assignEmployeeToDefaultManager(User $employee): ?User
    {
        if (!$employee->isEmployee()) {
            return null;
        }

        $manager = $this->resolveDefaultStudioManager((int) $employee->studio_id, (int) $employee->tenant_id, (int) $employee->id);
        if (!$manager) {
            return null;
        }

        $employee->parent = $manager->id;
        $employee->save();

        return $manager;
    }

    public function reconcileTenantEmployees(?int $tenantId = null): array
    {
        $tenantIds = $tenantId
            ? [$tenantId]
            : Tenant::query()->pluck('id')->all();

        $summary = [
            'checked' => 0,
            'reassigned' => 0,
            'unresolved' => [],
        ];

        foreach ($tenantIds as $currentTenantId) {
            $employees = User::query()
                ->with('parentUser')
                ->where('tenant_id', $currentTenantId)
                ->whereIn('type', [User::ROLE_EMPLOYEE, 'customer'])
                ->get();

            foreach ($employees as $employee) {
                $summary['checked']++;

                if ($this->hasValidManagerOwner($employee)) {
                    continue;
                }

                $manager = $this->assignEmployeeToDefaultManager($employee);

                if ($manager) {
                    $summary['reassigned']++;
                    continue;
                }

                $summary['unresolved'][] = $employee->id;
            }
        }

        return $summary;
    }

    public function unresolvedEmployees(?int $tenantId = null): Collection
    {
        $query = User::query()
            ->with(['parentUser', 'studio'])
            ->whereIn('type', [User::ROLE_EMPLOYEE, 'customer']);

        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        }

        return $query->get()->filter(function (User $employee) {
            return !$this->hasValidManagerOwner($employee);
        })->values();
    }
}
