<?php

namespace Tests\Unit;

use App\Models\Ticket;
use PHPUnit\Framework\TestCase;

class TicketStatusTest extends TestCase
{
    public function test_phase_one_statuses_are_available(): void
    {
        $this->assertContains('Waiting for Employee', Ticket::$statues);
        $this->assertContains('Escalated', Ticket::$statues);
        $this->assertContains('New Ticket', Ticket::$statues);
    }
}
