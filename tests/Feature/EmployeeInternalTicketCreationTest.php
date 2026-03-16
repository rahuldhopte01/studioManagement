<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Permission;
use App\Models\Priority;
use App\Models\Role;
use App\Models\Studio;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmployeeInternalTicketCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_sees_internal_create_action_and_reduced_form(): void
    {
        [$employee] = $this->seedEmployeeBranchContext();

        $newChatResponse = $this->actingAs($employee)->get(route('admin.new.chat'));
        $newChatResponse->assertOk();
        $newChatResponse->assertSee(route('admin.tickets.create'), false);

        $createResponse = $this->actingAs($employee)->get(route('admin.tickets.create'));
        $createResponse->assertOk();
        $createResponse->assertSee('Create Internal Ticket');
        $createResponse->assertSee($employee->name);
        $createResponse->assertSee($employee->email);
        $createResponse->assertDontSee('name="agent"', false);
        $createResponse->assertDontSee('name="status"', false);
    }

    public function test_employee_ticket_creation_is_auto_routed_with_branch_scoping(): void
    {
        Mail::fake();

        [$employee, $studioAdmin, $employeeCategory, $employeePriority, $otherCategory] = $this->seedEmployeeBranchContext();

        $response = $this->actingAs($employee)->post(route('admin.tickets.store'), [
            'name' => 'Tampered Name',
            'email' => 'hacker@example.com',
            'category' => $employeeCategory->id,
            'subject' => 'Broken treadmill',
            'status' => 'Closed',
            'description' => 'Needs branch-only internal attention.',
            'priority' => $employeePriority->id,
            'agent' => 999999,
            'studio_id' => 999999,
        ]);

        $response->assertRedirect(route('admin.new.chat'));
        $response->assertSessionHas('success');

        $ticket = Ticket::query()->first();
        $this->assertNotNull($ticket);
        $this->assertSame($employee->name, $ticket->name);
        $this->assertSame($employee->email, $ticket->email);
        $this->assertSame($employee->id, (int) $ticket->created_by);
        $this->assertSame($employee->studio_id, (int) $ticket->studio_id);
        $this->assertSame($studioAdmin->id, (int) $ticket->is_assign);
        $this->assertSame('Assigned', $ticket->is_ticket_assign_to_agent);
        $this->assertSame('New Ticket', $ticket->status);
        $this->assertSame('EmployeeInternal', $ticket->type);
        $this->assertSame($employeeCategory->id, (int) $ticket->category_id);
        $this->assertSame($employeePriority->id, (int) $ticket->priority);

        $forbiddenResponse = $this->actingAs($employee)->from(route('admin.tickets.create'))->post(route('admin.tickets.store'), [
            'category' => $otherCategory->id,
            'subject' => 'Cross branch attempt',
            'description' => 'Should be rejected.',
            'priority' => $employeePriority->id,
        ]);

        $forbiddenResponse->assertRedirect(route('admin.tickets.create'));
        $forbiddenResponse->assertSessionHas('error');
        $this->assertCount(1, Ticket::query()->get());
    }

    private function seedEmployeeBranchContext(): array
    {
        $studioA = Studio::create([
            'name' => 'Studio A',
            'created_by' => 1,
        ]);

        $studioB = Studio::create([
            'name' => 'Studio B',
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
            'studio_id' => $studioA->id,
            'lang' => 'en',
        ]);

        $studioAdmin = User::create([
            'name' => 'Studio Admin',
            'email' => 'studioadmin@example.com',
            'password' => Hash::make('1234'),
            'parent' => $superAdmin->id,
            'type' => User::ROLE_STUDIO_ADMIN,
            'is_enable_login' => 1,
            'created_by' => $superAdmin->id,
            'studio_id' => $studioA->id,
            'lang' => 'en',
        ]);

        $employee = User::create([
            'name' => 'Employee',
            'email' => 'employee@example.com',
            'password' => Hash::make('1234'),
            'parent' => $superAdmin->id,
            'type' => User::ROLE_EMPLOYEE,
            'is_enable_login' => 1,
            'created_by' => $superAdmin->id,
            'studio_id' => $studioA->id,
            'lang' => 'en',
        ]);

        $superAdminRole = Role::firstOrCreate([
            'name' => User::ROLE_SUPER_ADMIN,
        ], [
            'created_by' => 0,
        ]);
        $studioAdminRole = Role::firstOrCreate([
            'name' => User::ROLE_STUDIO_ADMIN,
        ], [
            'created_by' => $superAdmin->id,
        ]);
        $employeeRole = Role::firstOrCreate([
            'name' => User::ROLE_EMPLOYEE,
        ], [
            'created_by' => $superAdmin->id,
        ]);

        $permissions = collect([
            'ticket manage',
            'ticket create',
            'ticket reply',
            'ticket show',
        ])->map(function ($permissionName) use ($superAdmin) {
            return Permission::firstOrCreate([
                'name' => $permissionName,
            ], [
                'guard_name' => 'web',
                'module' => 'General',
                'created_by' => $superAdmin->id,
            ]);
        });

        foreach ($permissions as $permission) {
            $employeeRole->givePermission($permission);
            $studioAdminRole->givePermission($permission);
            $superAdminRole->givePermission($permission);
        }

        $superAdmin->addRole($superAdminRole);
        $studioAdmin->addRole($studioAdminRole);
        $employee->addRole($employeeRole);

        $employeeCategory = Category::create([
            'name' => 'Maintenance',
            'color' => '#123456',
            'created_by' => $superAdmin->id,
            'studio_id' => $studioA->id,
        ]);

        $otherCategory = Category::create([
            'name' => 'Other Branch',
            'color' => '#654321',
            'created_by' => $superAdmin->id,
            'studio_id' => $studioB->id,
        ]);

        $employeePriority = Priority::create([
            'name' => 'High',
            'color' => '#ff0000',
            'created_by' => $superAdmin->id,
            'studio_id' => $studioA->id,
        ]);

        return [$employee, $studioAdmin, $employeeCategory, $employeePriority, $otherCategory];
    }
}
