<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\TenantUserOwnershipService;
use Illuminate\Console\Command;

class ReconcileTenantSync extends Command
{
    protected $signature = 'tenant:reconcile-sync {tenant_id? : Optional tenant ID}';

    protected $description = 'Reconcile tenant employee ownership and storage usage snapshots.';

    public function handle(TenantUserOwnershipService $tenantUserOwnershipService): int
    {
        $tenantId = $this->argument('tenant_id');

        if ($tenantId && !Tenant::query()->whereKey($tenantId)->exists()) {
            $this->error(__('Tenant not found.'));
            return self::FAILURE;
        }

        $ownershipSummary = $tenantUserOwnershipService->reconcileTenantEmployees($tenantId ? (int) $tenantId : null);

        $tenantIds = $tenantId
            ? [(int) $tenantId]
            : Tenant::query()->pluck('id')->all();

        foreach ($tenantIds as $currentTenantId) {
            syncTenantStorageUsage($currentTenantId);
        }

        $this->info(__('Tenant reconciliation completed.'));
        $this->line(__('Employees checked: :count', ['count' => $ownershipSummary['checked']]));
        $this->line(__('Employees reassigned: :count', ['count' => $ownershipSummary['reassigned']]));
        $this->line(__('Employees still unresolved: :count', ['count' => count($ownershipSummary['unresolved'])]));

        if (!empty($ownershipSummary['unresolved'])) {
            $this->warn(__('Unresolved employee IDs: :ids', ['ids' => implode(', ', $ownershipSummary['unresolved'])]));
        }

        return self::SUCCESS;
    }
}
