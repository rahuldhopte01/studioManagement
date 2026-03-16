<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Priority;
use App\Models\Studio;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudioTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_studio_admin_only_sees_tickets_from_their_studio(): void
    {
        [$studioOne, $studioTwo] = $this->createStudios();
        [$categoryOne, $categoryTwo] = $this->createCategories($studioOne, $studioTwo);
        [$priorityOne, $priorityTwo] = $this->createPriorities($studioOne, $studioTwo);

        $studioAdmin = User::factory()->create([
            'type' => User::ROLE_STUDIO_ADMIN,
            'studio_id' => $studioOne->id,
            'created_by' => 1,
        ]);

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

        $employee = User::factory()->create([
            'type' => User::ROLE_EMPLOYEE,
            'studio_id' => $studioOne->id,
            'created_by' => 1,
        ]);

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

    public function test_super_admin_workspace_scope_only_returns_escalated_tickets(): void
    {
        [$studioOne] = $this->createStudios();
        [$categoryOne] = $this->createCategories($studioOne);
        [$priorityOne] = $this->createPriorities($studioOne);

        $superAdmin = User::factory()->create([
            'type' => User::ROLE_SUPER_ADMIN,
            'studio_id' => $studioOne->id,
            'created_by' => 0,
        ]);

        $this->createTicket($studioOne->id, $categoryOne->id, $priorityOne->id, 31, 'New Ticket');
        $escalatedTicket = $this->createTicket($studioOne->id, $categoryOne->id, $priorityOne->id, 32, 'Escalated', [
            'escalated_by_user_id' => $superAdmin->id,
            'escalated_at' => now(),
        ]);

        $visibleIds = ticketVisibleQuery($superAdmin)->pluck('id')->all();

        $this->assertSame([$escalatedTicket->id], $visibleIds);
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
}
