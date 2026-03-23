<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TicketAssignmentService
{
    public function ensurePrimaryManagerAssignment(Ticket $ticket): void
    {
        $ticket->loadMissing('assignedManagers');

        $primaryOwnerId = (int) $ticket->is_assign;
        $managerIds = $ticket->assignedManagers->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($primaryOwnerId > 0 && !in_array($primaryOwnerId, $managerIds, true)) {
            $this->assign($ticket, [$primaryOwnerId], []);
            return;
        }

        if ($primaryOwnerId === 0 && !empty($managerIds)) {
            $primaryOwnerId = $managerIds[0];
        }

        if ($primaryOwnerId > 0) {
            $ticket->assignedManagers()->syncWithPivotValues($managerIds, ['is_primary' => false], false);
            foreach ($managerIds as $managerId) {
                $ticket->assignedManagers()->updateExistingPivot($managerId, [
                    'is_primary' => $managerId === $primaryOwnerId,
                ]);
            }

            if ((int) $ticket->is_assign !== $primaryOwnerId) {
                $ticket->forceFill([
                    'is_assign' => $primaryOwnerId,
                    'is_ticket_assign_to_agent' => 'Assigned',
                ])->save();
            }
        }
    }

    public function assign(Ticket $ticket, array $managerIds, array $employeeIds, ?int $preferredPrimaryId = null): array
    {
        $managerIds = $this->normalizeIds($managerIds);
        $employeeIds = $this->normalizeIds($employeeIds);

        $validManagerIds = User::query()
            ->whereIn('id', $managerIds)
            ->where('tenant_id', $ticket->tenant_id)
            ->where('studio_id', $ticket->studio_id)
            ->whereIn('type', [User::ROLE_STUDIO_ADMIN, 'agent'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($validManagerIds)) {
            throw new InvalidArgumentException(__('At least one valid studio admin must be assigned from this studio.'));
        }

        if (count($validManagerIds) !== count($managerIds)) {
            throw new InvalidArgumentException(__('Selected studio admins must belong to this studio.'));
        }

        $validEmployeeIds = User::query()
            ->whereIn('id', $employeeIds)
            ->where('tenant_id', $ticket->tenant_id)
            ->where('studio_id', $ticket->studio_id)
            ->whereIn('type', [User::ROLE_EMPLOYEE, 'customer'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (count($validEmployeeIds) !== count($employeeIds)) {
            throw new InvalidArgumentException(__('Selected employees must belong to this studio.'));
        }

        $ticket->loadMissing('assignedManagers', 'assignedEmployees');

        $oldManagerIds = $ticket->assignedManagers->pluck('id')->map(fn ($id) => (int) $id)->all();
        $oldEmployeeIds = $ticket->assignedEmployees->pluck('id')->map(fn ($id) => (int) $id)->all();
        $existingPrimaryId = (int) $ticket->is_assign;

        $primaryManagerId = $this->resolvePrimaryManagerId(
            $validManagerIds,
            $existingPrimaryId,
            $preferredPrimaryId
        );

        DB::transaction(function () use ($ticket, $validManagerIds, $validEmployeeIds, $primaryManagerId) {
            $ticket->assignedManagers()->sync($this->buildManagerSyncPayload($validManagerIds, $primaryManagerId));
            $ticket->assignedEmployees()->sync($validEmployeeIds);

            $ticket->forceFill([
                'is_assign' => $primaryManagerId,
                'is_ticket_assign_to_agent' => 'Assigned',
            ])->save();
        });

        $ticket->load('assignedManagers', 'assignedEmployees');

        return [
            'primary_manager_id' => $primaryManagerId,
            'old_manager_ids' => $oldManagerIds,
            'new_manager_ids' => $validManagerIds,
            'old_employee_ids' => $oldEmployeeIds,
            'new_employee_ids' => $validEmployeeIds,
        ];
    }

    protected function resolvePrimaryManagerId(array $managerIds, int $existingPrimaryId, ?int $preferredPrimaryId = null): int
    {
        $preferredPrimaryId = (int) $preferredPrimaryId;
        if ($preferredPrimaryId > 0 && in_array($preferredPrimaryId, $managerIds, true)) {
            return $preferredPrimaryId;
        }

        if ($existingPrimaryId > 0 && in_array($existingPrimaryId, $managerIds, true)) {
            return $existingPrimaryId;
        }

        return $managerIds[0];
    }

    protected function buildManagerSyncPayload(array $managerIds, int $primaryManagerId): array
    {
        $payload = [];

        foreach ($managerIds as $managerId) {
            $payload[$managerId] = [
                'is_primary' => $managerId === $primaryManagerId,
            ];
        }

        return $payload;
    }

    protected function normalizeIds(array $ids): array
    {
        return collect($ids)
            ->flatten()
            ->map(function ($id) {
                return (int) $id;
            })
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }
}
