<?php

namespace Tests\Feature;

use App\Models\Studio;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TicketMultiAssigneeAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_assign_multiple_managers_and_employees_and_keep_primary_owner(): void
    {
        [$superAdmin, $studioAdminOne, $studioAdminTwo, $employeeOne, $employeeTwo, $ticket] = $this->seedAssignmentContext();

        $response = $this->actingAs($superAdmin)->get(
            route('admin.ticket.assign.change', ['id' => $ticket->id]) . '?' . http_build_query([
                'assign' => [$studioAdminOne->id, $studioAdminTwo->id],
                'employee_assign' => [$employeeOne->id, $employeeTwo->id],
            ])
        );

        $response->assertOk()->assertJson([
            'status' => 'success',
        ]);

        $ticket->refresh()->load('assignedManagers', 'assignedEmployees');

        $this->assertSame($studioAdminOne->id, (int) $ticket->is_assign);
        $managerIds = $ticket->assignedManagers->pluck('id')->sort()->values()->all();
        $employeeIds = $ticket->assignedEmployees->pluck('id')->sort()->values()->all();
        $this->assertSame(
            collect([$studioAdminOne->id, $studioAdminTwo->id])->sort()->values()->all(),
            $managerIds
        );
        $this->assertSame(
            collect([$employeeOne->id, $employeeTwo->id])->sort()->values()->all(),
            $employeeIds
        );
        $this->assertSame(
            [$studioAdminOne->id],
            $ticket->assignedManagers->where('pivot.is_primary', true)->pluck('id')->values()->all()
        );
    }

    public function test_removing_current_primary_promotes_first_selected_manager(): void
    {
        [$superAdmin, $studioAdminOne, $studioAdminTwo, $employeeOne, $employeeTwo, $ticket] = $this->seedAssignmentContext();

        $response = $this->actingAs($superAdmin)->get(
            route('admin.ticket.assign.change', ['id' => $ticket->id]) . '?' . http_build_query([
                'assign' => [$studioAdminTwo->id],
                'employee_assign' => [$employeeOne->id],
            ])
        );

        $response->assertOk()->assertJson([
            'status' => 'success',
        ]);

        $ticket->refresh()->load('assignedManagers');

        $this->assertSame($studioAdminTwo->id, (int) $ticket->is_assign);
        $this->assertSame(
            [$studioAdminTwo->id],
            $ticket->assignedManagers->where('pivot.is_primary', true)->pluck('id')->values()->all()
        );
    }

    public function test_cross_studio_assignments_are_rejected_and_employee_cannot_update_assignments(): void
    {
        [$superAdmin, $studioAdminOne, $studioAdminTwo, $employeeOne, $employeeTwo, $ticket, $otherStudioAdmin, $otherEmployee] = $this->seedAssignmentContext();

        $crossStudioResponse = $this->actingAs($superAdmin)->get(
            route('admin.ticket.assign.change', ['id' => $ticket->id]) . '?' . http_build_query([
                'assign' => [$studioAdminOne->id, $otherStudioAdmin->id],
                'employee_assign' => [$employeeOne->id, $otherEmployee->id],
            ])
        );

        $crossStudioResponse->assertOk()->assertJson([
            'status' => 'error',
        ]);

        $employeeResponse = $this->actingAs($employeeOne)->get(
            route('admin.ticket.assign.change', ['id' => $ticket->id]) . '?' . http_build_query([
                'assign' => [$studioAdminOne->id],
                'employee_assign' => [$employeeOne->id],
            ])
        );

        $employeeResponse->assertOk()->assertJson([
            'status' => 'error',
        ]);
    }

    public function test_assigned_employee_can_view_ticket(): void
    {
        [$superAdmin, $studioAdminOne, $studioAdminTwo, $employeeOne, $employeeTwo, $ticket] = $this->seedAssignmentContext();

        $this->actingAs($superAdmin)->get(
            route('admin.ticket.assign.change', ['id' => $ticket->id]) . '?' . http_build_query([
                'assign' => [$studioAdminOne->id],
                'employee_assign' => [$employeeTwo->id],
            ])
        );

        $visibleTicketIds = ticketVisibleQuery($employeeTwo)->pluck('id')->all();

        $this->assertContains($ticket->id, $visibleTicketIds);
    }

    private function seedAssignmentContext(): array
    {
        $tenant = Tenant::create([
            'name' => 'Tenant A',
            'slug' => 'tenant-a',
            'status' => 'active',
        ]);

        $studioOne = Studio::create([
            'name' => 'Studio One',
            'tenant_id' => $tenant->id,
            'created_by' => 1,
        ]);

        $studioTwo = Studio::create([
            'name' => 'Studio Two',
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
            'studio_id' => $studioOne->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $tenant->update(['owner_user_id' => $superAdmin->id]);

        $studioAdminOne = User::create([
            'name' => 'Studio Admin One',
            'email' => 'studioadmin1@example.com',
            'password' => Hash::make('1234'),
            'parent' => $superAdmin->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $superAdmin->id,
            'studio_id' => $studioOne->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $studioAdminTwo = User::create([
            'name' => 'Studio Admin Two',
            'email' => 'studioadmin2@example.com',
            'password' => Hash::make('1234'),
            'parent' => $superAdmin->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $superAdmin->id,
            'studio_id' => $studioOne->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $otherStudioAdmin = User::create([
            'name' => 'Other Studio Admin',
            'email' => 'otherstudioadmin@example.com',
            'password' => Hash::make('1234'),
            'parent' => $superAdmin->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $superAdmin->id,
            'studio_id' => $studioTwo->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $employeeOne = User::create([
            'name' => 'Employee One',
            'email' => 'employee1@example.com',
            'password' => Hash::make('1234'),
            'parent' => $studioAdminOne->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 1,
            'created_by' => $superAdmin->id,
            'studio_id' => $studioOne->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $employeeTwo = User::create([
            'name' => 'Employee Two',
            'email' => 'employee2@example.com',
            'password' => Hash::make('1234'),
            'parent' => $studioAdminOne->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 1,
            'created_by' => $superAdmin->id,
            'studio_id' => $studioOne->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $otherEmployee = User::create([
            'name' => 'Other Employee',
            'email' => 'otheremployee@example.com',
            'password' => Hash::make('1234'),
            'parent' => $otherStudioAdmin->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 1,
            'created_by' => $superAdmin->id,
            'studio_id' => $studioTwo->id,
            'tenant_id' => $tenant->id,
            'lang' => 'en',
        ]);

        $ticket = Ticket::create([
            'ticket_id' => 'TICKET-1',
            'name' => 'Employee One',
            'email' => $employeeOne->email,
            'category_id' => 1,
            'priority' => 1,
            'subject' => 'Need help',
            'status' => 'New Ticket',
            'is_assign' => $studioAdminOne->id,
            'description' => 'Ticket body',
            'attachments' => json_encode([]),
            'note' => '',
            'created_by' => $employeeOne->id,
            'studio_id' => $studioOne->id,
            'tenant_id' => $tenant->id,
            'type' => 'EmployeeInternal',
            'is_ticket_assign_to_agent' => 'Assigned',
        ]);

        return [
            $superAdmin,
            $studioAdminOne,
            $studioAdminTwo,
            $employeeOne,
            $employeeTwo,
            $ticket,
            $otherStudioAdmin,
            $otherEmployee,
        ];
    }
}
