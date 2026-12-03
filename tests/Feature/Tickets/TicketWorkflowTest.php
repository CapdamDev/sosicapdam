<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_folio_and_timestamps_follow_the_status(): void
    {
        $ticket = Ticket::factory()->create();
        $this->assertSame(sprintf('TK-%05d', $ticket->id), $ticket->fresh()->folio);
        $this->assertSame(TicketStatus::New, $ticket->status);

        $ticket->update(['status' => TicketStatus::Resolved, 'resolution' => 'ok']);
        $this->assertNotNull($ticket->resolved_at);

        $ticket->update(['status' => TicketStatus::InProgress]);
        $this->assertNull($ticket->resolved_at, 'Reopening clears the resolution time');
    }

    public function test_technician_takes_classifies_and_resolves(): void
    {
        $tecnico = $this->actingAsRole('Técnico');
        $ticket = Ticket::factory()->create();

        Livewire::test(ListTickets::class)
            ->assertCanSeeTableRecords([$ticket])
            ->callAction(TestAction::make('take')->table($ticket))
            ->callAction(TestAction::make('classify')->table($ticket), ['priority' => TicketPriority::Urgent->value])
            ->callAction(TestAction::make('resolve')->table($ticket), ['resolution' => 'Se reinició el switch del área.']);

        $ticket->refresh();
        $this->assertTrue($ticket->assignee->is($tecnico));
        $this->assertSame(TicketPriority::Urgent, $ticket->priority);
        $this->assertSame(TicketStatus::Resolved, $ticket->status);
        $this->assertNotNull($ticket->taken_at);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertSame('Se reinició el switch del área.', $ticket->resolution);
    }

    public function test_read_only_users_see_tickets_but_cannot_act(): void
    {
        $this->actingAsRole('Consulta');
        $ticket = Ticket::factory()->create();

        $this->get(TicketResource::getUrl('view', ['record' => $ticket]))->assertOk();
        $this->get(TicketResource::getUrl('edit', ['record' => $ticket]))->assertForbidden();

        Livewire::test(ListTickets::class)
            ->assertCanSeeTableRecords([$ticket])
            ->assertActionHidden(TestAction::make('take')->table($ticket));
    }

    public function test_staff_can_register_a_phone_report(): void
    {
        $this->actingAsRole('Técnico');

        $this->get(TicketResource::getUrl('create'))->assertOk();
        $this->get(TicketResource::getUrl())->assertOk()->assertSee('Abiertos');
    }
}
