<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Studio;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\TicketAudit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TicketHistoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolved_tickets_move_out_of_active_conversation_and_into_history(): void
    {
        [$superAdmin, $studioAdmin, $employee, $activeTicket, $resolvedTicket] = $this->seedHistoryContext();

        $this->assignPermissions($superAdmin, ['ticket manage', 'ticket edit']);

        $this->actingAs($superAdmin)
            ->get(route('admin.new.chat'))
            ->assertOk()
            ->assertSee($activeTicket->name)
            ->assertDontSee($resolvedTicket->name);

        $this->actingAs($superAdmin)
            ->get(route('admin.ticket-history'))
            ->assertOk()
            ->assertSee('Ticket History')
            ->assertSee($resolvedTicket->name)
            ->assertDontSee($activeTicket->name);
    }

    public function test_marking_ticket_resolved_redirects_to_history_and_creates_audit(): void
    {
        [$superAdmin, $studioAdmin, $employee, $activeTicket] = $this->seedHistoryContext();

        $this->assignPermissions($superAdmin, ['ticket manage', 'ticket edit']);

        $response = $this->actingAs($superAdmin)
            ->get(route('admin.ticket.status.change', ['id' => $activeTicket->id, 'status' => 'Resolved']));

        $response->assertOk()->assertJson([
            'status' => 'success',
            'redirect_url' => route('admin.ticket-history', ['ticket_id' => $activeTicket->id]),
        ]);

        $activeTicket->refresh();

        $this->assertSame('Resolved', $activeTicket->status);
        $this->assertNotNull($activeTicket->reslove_at);
        $this->assertDatabaseHas('ticket_audits', [
            'ticket_id' => $activeTicket->id,
            'action' => 'resolved',
        ]);
    }

    public function test_super_admin_and_studio_admin_can_reopen_but_employee_cannot(): void
    {
        [$superAdmin, $studioAdmin, $employee, $activeTicket, $resolvedTicket] = $this->seedHistoryContext();

        $this->assignPermissions($superAdmin, ['ticket manage', 'ticket edit']);
        $this->assignPermissions($studioAdmin, ['ticket manage', 'ticket edit']);
        $this->assignPermissions($employee, ['ticket manage']);

        $this->actingAs($employee)
            ->post(route('admin.ticket.reopen', ['id' => $resolvedTicket->id]))
            ->assertForbidden();

        $this->actingAs($studioAdmin)
            ->post(route('admin.ticket.reopen', ['id' => $resolvedTicket->id]))
            ->assertOk()
            ->assertJson([
                'status' => 'success',
                'redirect_url' => route('admin.new.chat', ['ticket_id' => $resolvedTicket->id, 'view' => 'active']),
            ]);

        $resolvedTicket->refresh();
        $this->assertSame('In Progress', $resolvedTicket->status);
        $this->assertNull($resolvedTicket->reslove_at);
        $this->assertDatabaseHas('ticket_audits', [
            'ticket_id' => $resolvedTicket->id,
            'action' => 'reopened',
        ]);
    }

    public function test_employee_history_scope_only_shows_owned_or_assigned_resolved_tickets(): void
    {
        [$superAdmin, $studioAdmin, $employee, $activeTicket, $resolvedTicket] = $this->seedHistoryContext();

        $this->assignPermissions($employee, ['ticket manage']);
        $employee->refresh();

        $otherEmployee = User::create([
            'name' => 'Other Employee',
            'email' => 'other-history@example.com',
            'password' => Hash::make('1234'),
            'parent' => $studioAdmin->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 1,
            'created_by' => $superAdmin->id,
            'studio_id' => $studioAdmin->studio_id,
            'tenant_id' => $superAdmin->tenant_id,
            'lang' => 'en',
        ]);

        $foreignResolved = Ticket::create([
            'ticket_id' => 'HISTORY-FOREIGN',
            'name' => 'Foreign Resolved',
            'email' => $otherEmployee->email,
            'category_id' => 1,
            'priority' => 1,
            'subject' => 'Foreign resolved',
            'status' => 'Resolved',
            'is_assign' => $studioAdmin->id,
            'description' => 'Foreign ticket body',
            'attachments' => json_encode([]),
            'note' => '',
            'created_by' => $otherEmployee->id,
            'studio_id' => $studioAdmin->studio_id,
            'tenant_id' => $superAdmin->tenant_id,
            'type' => 'EmployeeInternal',
            'is_ticket_assign_to_agent' => 'Assigned',
            'reslove_at' => now(),
        ]);

        $this->actingAs($employee)
            ->get(route('admin.ticket-history'))
            ->assertOk()
            ->assertSee($resolvedTicket->name)
            ->assertDontSee($foreignResolved->name);
    }

    public function test_resolved_tickets_are_read_only_until_reopened(): void
    {
        [$superAdmin, $studioAdmin, $employee, $activeTicket, $resolvedTicket] = $this->seedHistoryContext();

        $this->assignPermissions($employee, ['ticket manage', 'ticket reply']);
        $employee->refresh();

        $this->actingAs($employee)
            ->post(route('admin.reply.store', ['id' => $resolvedTicket->id]), [
                'reply_description' => 'Trying to reply to resolved ticket',
            ])
            ->assertOk()
            ->assertJson([
                'status' => 'error',
                'message' => 'Resolved tickets are read-only until reopened.',
            ]);
    }

    private function seedHistoryContext(): array
    {
        $tenant = Tenant::create([
            'name' => 'Tenant A',
            'slug' => 'tenant-a',
            'status' => 'active',
        ]);

        $studio = Studio::create([
            'name' => 'Studio One',
            'tenant_id' => $tenant->id,
            'created_by' => 1,
        ]);

        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('1234'),
            'parent' => 0,
            'type' => User::ROLE_SUPER_ADMIN,
            'is_enable_login' => 1,
            'created_by' => 0,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $tenant->update(['owner_user_id' => $superAdmin->id]);

        $studioAdmin = User::create([
            'name' => 'Studio Admin',
            'email' => 'studioadmin@example.com',
            'password' => Hash::make('1234'),
            'parent' => $superAdmin->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $superAdmin->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $employee = User::create([
            'name' => 'Employee',
            'email' => 'employee@example.com',
            'password' => Hash::make('1234'),
            'parent' => $studioAdmin->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 1,
            'created_by' => $superAdmin->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $activeTicket = Ticket::create([
            'ticket_id' => 'HISTORY-ACTIVE',
            'name' => 'Active Employee Ticket',
            'email' => $employee->email,
            'category_id' => 1,
            'priority' => 1,
            'subject' => 'Need help',
            'status' => 'In Progress',
            'is_assign' => $studioAdmin->id,
            'description' => 'Active ticket body',
            'attachments' => json_encode([]),
            'note' => '',
            'created_by' => $employee->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'type' => 'EmployeeInternal',
            'is_ticket_assign_to_agent' => 'Assigned',
        ]);

        $resolvedTicket = Ticket::create([
            'ticket_id' => 'HISTORY-RESOLVED',
            'name' => 'Resolved Employee Ticket',
            'email' => $employee->email,
            'category_id' => 1,
            'priority' => 1,
            'subject' => 'Finished work',
            'status' => 'Resolved',
            'is_assign' => $studioAdmin->id,
            'description' => 'Resolved ticket body',
            'attachments' => json_encode([]),
            'note' => '',
            'created_by' => $employee->id,
            'studio_id' => $studio->id,
            'tenant_id' => $tenant->id,
            'type' => 'EmployeeInternal',
            'is_ticket_assign_to_agent' => 'Assigned',
            'reslove_at' => now(),
        ]);

        TicketAudit::create([
            'ticket_id' => $resolvedTicket->id,
            'studio_id' => $studio->id,
            'action' => 'resolved',
            'performed_by' => $studioAdmin->id,
            'old_value' => ['status' => 'In Progress'],
            'new_value' => ['status' => 'Resolved'],
            'note' => 'Ticket marked as resolved.',
        ]);

        return [$superAdmin, $studioAdmin, $employee, $activeTicket, $resolvedTicket];
    }

    private function assignPermissions(User $user, array $permissions): void
    {
        $role = Role::firstOrCreate(
            ['name' => $user->type],
            ['created_by' => $user->rootOwnerId()]
        );

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate(
                ['name' => $permissionName],
                [
                    'guard_name' => 'web',
                    'module' => 'General',
                    'created_by' => 0,
                ]
            );

            if (!$role->hasPermission($permissionName)) {
                $role->givePermission($permission);
            }

            if (!$user->isAbleTo($permissionName)) {
                $user->givePermission($permission);
            }
        }

        if (!$user->hasRole($role->name)) {
            $user->addRole($role);
        }
    }
}
