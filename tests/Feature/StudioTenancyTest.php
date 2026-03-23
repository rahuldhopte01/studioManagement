<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Priority;
use App\Models\Studio;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudioTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_studio_admin_only_sees_tickets_from_their_studio(): void
    {
        [$studioOne, $studioTwo] = $this->createStudios();
        [$categoryOne, $categoryTwo] = $this->createCategories($studioOne, $studioTwo);
        [$priorityOne, $priorityTwo] = $this->createPriorities($studioOne, $studioTwo);

        $owner = $this->makeUser('owner@example.com', User::ROLE_SUPER_ADMIN, $studioOne->id, 0, 0);
        $studioAdmin = $this->makeUser('studioadmin@example.com', User::ROLE_STUDIO_ADMIN, $studioOne->id, $owner->id, $owner->id);

        $ticketOne = $this->createTicket($studioOne->id, $categoryOne->id, $priorityOne->id, 11);
        $this->createTicket($studioTwo->id, $categoryTwo->id, $priorityTwo->id, 12);

        $visibleIds = ticketVisibleQuery($studioAdmin)->pluck('id')->all();

        $this->assertSame([$ticketOne->id], $visibleIds);
    }

    public function test_employee_only_sees_their_own_tickets(): void
    {
        [$studioOne] = $this->createStudios();
        [$categoryOne] = $this->createCategories($studioOne);
        [$priorityOne] = $this->createPriorities($studioOne);

        $owner = $this->makeUser('owner@example.com', User::ROLE_SUPER_ADMIN, $studioOne->id, 0, 0);
        $employee = $this->makeUser('employee@example.com', User::ROLE_EMPLOYEE, $studioOne->id, $owner->id, $owner->id);

        $ownTicket = Ticket::create([
            'ticket_id' => 'employee-ticket',
            'name' => 'Employee Ticket',
            'email' => $employee->email,
            'category_id' => $categoryOne->id,
            'priority' => $priorityOne->id,
            'subject' => 'Own subject',
            'status' => 'New Ticket',
            'description' => 'Own description',
            'created_by' => $employee->id,
            'studio_id' => $studioOne->id,
            'attachments' => json_encode([]),
            'type' => 'TicketForm',
        ]);

        $this->createTicket($studioOne->id, $categoryOne->id, $priorityOne->id, 22);

        $visibleIds = ticketVisibleQuery($employee)->pluck('id')->all();

        $this->assertSame([$ownTicket->id], $visibleIds);
    }

    public function test_super_admin_workspace_scope_returns_all_tenant_tickets(): void
    {
        [$studioOne] = $this->createStudios();
        [$categoryOne] = $this->createCategories($studioOne);
        [$priorityOne] = $this->createPriorities($studioOne);

        $superAdmin = $this->makeUser('admin@example.com', User::ROLE_SUPER_ADMIN, $studioOne->id, 0, 0);

        $tenantTicket = $this->createTicket($studioOne->id, $categoryOne->id, $priorityOne->id, 31, 'New Ticket');
        $escalatedTicket = $this->createTicket($studioOne->id, $categoryOne->id, $priorityOne->id, 32, 'Escalated', [
            'escalated_by_user_id' => $superAdmin->id,
            'escalated_at' => now(),
        ]);

        $visibleIds = ticketVisibleQuery($superAdmin)->pluck('id')->all();

        $this->assertSame([$tenantTicket->id, $escalatedTicket->id], $visibleIds);
    }

    private function createStudios(): array
    {
        return [
            Studio::create(['name' => 'Studio One', 'created_by' => 1]),
            Studio::create(['name' => 'Studio Two', 'created_by' => 1]),
        ];
    }

    private function createCategories(Studio ...$studios): array
    {
        return array_map(function (Studio $studio, int $index) {
            return Category::create([
                'name' => 'Category ' . ($index + 1),
                'color' => '#123456',
                'created_by' => 1,
                'studio_id' => $studio->id,
            ]);
        }, $studios, array_keys($studios));
    }

    private function createPriorities(Studio ...$studios): array
    {
        return array_map(function (Studio $studio, int $index) {
            return Priority::create([
                'name' => 'Priority ' . ($index + 1),
                'color' => '#654321',
                'created_by' => 1,
                'studio_id' => $studio->id,
            ]);
        }, $studios, array_keys($studios));
    }

    private function createTicket(
        int $studioId,
        int $categoryId,
        int $priorityId,
        int $suffix,
        string $status = 'New Ticket',
        array $overrides = []
    ): Ticket {
        return Ticket::create(array_merge([
            'ticket_id' => 'ticket-' . $suffix,
            'name' => 'Ticket ' . $suffix,
            'email' => 'ticket' . $suffix . '@example.com',
            'category_id' => $categoryId,
            'priority' => $priorityId,
            'subject' => 'Subject ' . $suffix,
            'status' => $status,
            'description' => 'Description ' . $suffix,
            'created_by' => $suffix,
            'studio_id' => $studioId,
            'attachments' => json_encode([]),
            'type' => 'TicketForm',
        ], $overrides));
    }

    private function makeUser(string $email, string $type, int $studioId, int $parent, int $createdBy): User
    {
        return User::create([
            'name' => ucfirst(str_replace('@example.com', '', $email)),
            'email' => $email,
            'password' => Hash::make('1234'),
            'parent' => $parent,
            'type' => $type,
            'is_enable_login' => 1,
            'created_by' => $createdBy,
            'studio_id' => $studioId,
            'lang' => 'en',
        ]);
    }
}
