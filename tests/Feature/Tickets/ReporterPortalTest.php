<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketCategory;
use App\Enums\TicketStatus;
use App\Enums\TicketTopic;
use App\Filament\Public\Auth\PublicRegister;
use App\Filament\Public\Pages\FolioLookup;
use App\Filament\Public\Pages\MyTickets;
use App\Filament\Public\Pages\ReportIssue;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReporterPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel('public');
    }

    public function test_public_pages_load_without_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Consultar un folio')->assertSee('Crear cuenta');
        $this->get('/consultar')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/mis-tickets')->assertRedirect('/login');
    }

    public function test_registration_creates_account_without_role_and_opens_my_tickets(): void
    {
        Livewire::test(PublicRegister::class)
            ->fillForm([
                'name' => 'Sandra',
                'last_name' => 'Delgado',
                'username' => 'Sandra.Delgado',
                'password' => 'secreto-123',
                'passwordConfirmation' => 'secreto-123',
            ])
            ->call('register')
            ->assertHasNoFormErrors()
            ->assertRedirect(MyTickets::getUrl(panel: 'public'));

        $user = User::query()->where('username', 'sandra.delgado')->sole();
        $this->assertNull($user->email);
        $this->assertSame('Sandra Delgado', $user->full_name);
        $this->assertTrue($user->isPortalOnly());
    }

    public function test_reporter_account_cannot_enter_admin(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/mis-tickets')->assertOk();
        $this->get('/admin')->assertForbidden();
    }

    public function test_signed_in_report_is_linked_and_name_prefilled(): void
    {
        $user = User::factory()->create(['name' => 'Sandra', 'last_name' => 'Delgado']);
        $this->actingAs($user);

        Livewire::test(ReportIssue::class)
            ->assertSchemaStateSet(['requester_first_name' => 'Sandra', 'requester_last_name' => 'Delgado'], 'form')
            ->fillForm([
                'category' => TicketCategory::General->value,
                'topic' => TicketTopic::NoInternet->value,
                'equipment_reference' => 'PC-01',
                'directorate_name' => 'Dirección Comercial',
                'area_name' => 'Facturación',
                'description' => 'No tengo internet desde la mañana.',
            ])
            ->call('submit')
            ->assertHasNoFormErrors();

        $this->assertTrue(Ticket::query()->sole()->requester->is($user));
    }

    public function test_my_tickets_shows_only_own_tickets(): void
    {
        $user = User::factory()->create();
        $mine = Ticket::factory()->count(2)->create(['requester_user_id' => $user->id]);
        $others = Ticket::factory()->create(['requester_user_id' => User::factory()->create()->id]);
        $anonymous = Ticket::factory()->create();
        $this->actingAs($user);

        Livewire::test(MyTickets::class)
            ->assertCanSeeTableRecords($mine)
            ->assertCanNotSeeTableRecords([$others, $anonymous]);
    }

    public function test_reporter_is_notified_when_ticket_is_taken_and_resolved(): void
    {
        $reporter = User::factory()->create();
        $technician = User::factory()->create(['name' => 'Luis Técnico']);
        $ticket = Ticket::factory()->create(['requester_user_id' => $reporter->id]);

        $ticket->take($technician);
        $ticket->resolve('Se reinició el switch.');

        $titles = $reporter->notifications()->get()->pluck('data.title');
        $this->assertCount(2, $titles);
        $this->assertContains("Tu ticket {$ticket->folio}: Resuelto", $titles);

        // Anonymous tickets don't notify anybody.
        Ticket::factory()->create()->take($technician);
        $this->assertSame(2, $reporter->notifications()->count());
    }

    public function test_folio_lookup_shows_status_but_no_personal_data(): void
    {
        $ticket = Ticket::factory()->create([
            'requester_first_name' => 'Sandra',
            'requester_last_name' => 'Delgado',
            'description' => 'Texto privado del reporte',
            'status' => TicketStatus::InProgress,
        ]);

        Livewire::test(FolioLookup::class)
            ->fillForm(['folio' => strtolower($ticket->folio)])
            ->call('search')
            ->assertSee($ticket->folio)
            ->assertSee('En proceso')
            ->assertDontSee('Sandra')
            ->assertDontSee('Texto privado del reporte');

        Livewire::test(FolioLookup::class)
            ->fillForm(['folio' => 'TK-99999'])
            ->call('search')
            ->assertSee('No encontramos ese folio');
    }

    public function test_folio_lookup_accepts_query_string(): void
    {
        $ticket = Ticket::factory()->create();

        $this->get('/consultar?folio='.$ticket->folio)->assertOk()->assertSee('Última actualización');
    }

    public function test_folio_normalization(): void
    {
        $this->assertSame('TK-00012', FolioLookup::normalize('tk 12'));
        $this->assertSame('TK-00012', FolioLookup::normalize('TK-00012'));
        $this->assertSame('TK-00012', FolioLookup::normalize('12'));
        $this->assertNull(FolioLookup::normalize('hola'));
    }
}
