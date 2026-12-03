<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketCategory;
use App\Enums\TicketTopic;
use App\Filament\Public\Pages\MyTickets;
use App\Filament\Public\Pages\ReportIssue;
use App\Filament\Resources\Tickets\Pages\EditTicket;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClaimTicketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel('public');
    }

    public function test_every_ticket_gets_a_private_access_code(): void
    {
        $ticket = Ticket::factory()->create();

        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{8}$/', $ticket->access_code);
        $this->assertArrayNotHasKey('access_code', $ticket->toArray());
    }

    public function test_anonymous_reporter_sees_folio_and_access_code(): void
    {
        $component = Livewire::test(ReportIssue::class)
            ->fillForm([
                'category' => TicketCategory::General->value,
                'topic' => TicketTopic::NoInternet->value,
                'requester_first_name' => 'Sandra',
                'equipment_reference' => 'PC-01',
                'directorate_name' => 'Dirección Comercial',
                'area_name' => 'Facturación',
                'description' => 'No tengo internet desde la mañana.',
            ])
            ->call('submit')
            ->assertHasNoFormErrors();

        $ticket = Ticket::query()->sole();
        $component->assertSee($ticket->folio)->assertSee($ticket->formatted_access_code);
    }

    public function test_claim_with_folio_and_code_adds_ticket_to_account(): void
    {
        $ticket = Ticket::factory()->create();
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(MyTickets::class)
            ->callAction('claim', ['folio' => strtolower($ticket->folio), 'code' => strtolower($ticket->formatted_access_code)])
            ->assertNotified("{$ticket->folio} se agregó a tus tickets")
            ->assertCanSeeTableRecords([$ticket]);

        $this->assertTrue($ticket->fresh()->requester->is($user));
    }

    public function test_wrong_code_or_unknown_folio_is_rejected_the_same_way(): void
    {
        $ticket = Ticket::factory()->create();
        $this->actingAs(User::factory()->create());

        Livewire::test(MyTickets::class)
            ->callAction('claim', ['folio' => $ticket->folio, 'code' => 'AAAA-AAAA'])
            ->assertNotified('Folio o código incorrecto');

        Livewire::test(MyTickets::class)
            ->callAction('claim', ['folio' => 'TK-99999', 'code' => $ticket->access_code])
            ->assertNotified('Folio o código incorrecto');

        $this->assertNull($ticket->fresh()->requester_user_id);
    }

    public function test_ticket_of_another_account_cannot_be_claimed(): void
    {
        $owner = User::factory()->create();
        $ticket = Ticket::factory()->create(['requester_user_id' => $owner->id]);
        $this->actingAs(User::factory()->create());

        Livewire::test(MyTickets::class)
            ->callAction('claim', ['folio' => $ticket->folio, 'code' => $ticket->access_code])
            ->assertNotified("{$ticket->folio} ya está ligado a otra cuenta");

        $this->assertTrue($ticket->fresh()->requester->is($owner));
    }

    public function test_claim_attempts_are_rate_limited(): void
    {
        $ticket = Ticket::factory()->create();
        $this->actingAs(User::factory()->create());

        // A failed attempt keeps the modal open, so each attempt uses a fresh page (the limit is per IP).
        for ($i = 0; $i < MyTickets::CLAIM_RATE_LIMIT; $i++) {
            Livewire::test(MyTickets::class)->callAction('claim', ['folio' => $ticket->folio, 'code' => 'AAAA-AAAA']);
        }

        Livewire::test(MyTickets::class)->callAction('claim', ['folio' => $ticket->folio, 'code' => $ticket->access_code])
            ->assertNotified('Demasiados intentos');

        $this->assertNull($ticket->fresh()->requester_user_id);
    }

    public function test_technician_can_link_a_ticket_to_an_account(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAsRole('Técnico');
        $reporter = User::factory()->create();
        $ticket = Ticket::factory()->create();

        Livewire::test(EditTicket::class, ['record' => $ticket->getRouteKey()])
            ->fillForm(['requester_user_id' => $reporter->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($ticket->fresh()->requester->is($reporter));
    }
}
