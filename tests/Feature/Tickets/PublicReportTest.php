<?php

namespace Tests\Feature\Tickets;

use App\Enums\TicketCategory;
use App\Enums\TicketStatus;
use App\Enums\TicketTopic;
use App\Filament\Public\Pages\ReportIssue;
use App\Models\Department;
use App\Models\Directorate;
use App\Models\Equipment;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class PublicReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('public'));
        RateLimiter::clear('livewire-rate-limiter:'.sha1(ReportIssue::class.'|submit|127.0.0.1'));
    }

    /** @return array<string, mixed> */
    private function validReport(array $overrides = []): array
    {
        return [
            'category' => TicketCategory::General->value,
            'topic' => TicketTopic::NoInternet->value,
            'requester_first_name' => 'Sandra',
            'requester_last_name' => 'Delgado',
            'requester_phone' => '214',
            'equipment_reference' => 'DK-CXGX-24',
            'directorate_name' => 'Dirección de Operación',
            'area_name' => 'Mantenimiento',
            'description' => 'No tengo internet desde esta mañana.',
            ...$overrides,
        ];
    }

    public function test_form_is_public_at_the_site_root(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Reportar un problema')
            ->assertSee('Soporte general')
            ->assertDontSee('Urgencia');
    }

    public function test_submitting_creates_ticket_links_pc_and_notifies_technicians(): void
    {
        $pc = Equipment::factory()->create(['hostname' => 'DK-CXGX-24']);
        $tecnico = User::factory()->create();
        $tecnico->assignRole('Técnico');
        $consulta = User::factory()->create();
        $consulta->assignRole('Consulta');

        $page = Livewire::test(ReportIssue::class)
            ->fillForm($this->validReport())
            ->call('submit')
            ->assertHasNoFormErrors();

        $ticket = Ticket::query()->sole();
        // Folio comes from the id (MySQL doesn't reset auto-increment between tests).
        $this->assertSame(sprintf('TK-%05d', $ticket->id), $ticket->folio);
        $page->assertSet('folio', $ticket->folio)->assertSee("Tu folio es {$ticket->folio}");
        $this->assertSame(TicketCategory::General, $ticket->category);
        $this->assertSame(TicketStatus::New, $ticket->status);
        $this->assertNull($ticket->priority, 'Urgency is set by technicians, not the reporter');
        $this->assertTrue($ticket->equipment->is($pc));
        $this->assertSame('Sandra Delgado', $ticket->requester_name);

        $this->assertSame(1, $tecnico->notifications()->count());
        $this->assertStringContainsString($ticket->folio, $tecnico->notifications()->first()->data['title']);
        $this->assertSame(0, $consulta->notifications()->count(), 'Read-only users are not notified');
    }

    public function test_last_name_and_phone_are_optional(): void
    {
        Livewire::test(ReportIssue::class)
            ->fillForm($this->validReport(['requester_last_name' => null, 'requester_phone' => null]))
            ->call('submit')
            ->assertHasNoFormErrors();

        $this->assertSame('Sandra', Ticket::query()->sole()->requester_name);
    }

    public function test_required_fields(): void
    {
        Livewire::test(ReportIssue::class)
            ->fillForm(['category' => null, 'topic' => null, 'requester_first_name' => null, 'equipment_reference' => null, 'directorate_name' => null, 'area_name' => null, 'description' => null])
            ->call('submit')
            ->assertHasFormErrors(['category', 'topic', 'requester_first_name', 'equipment_reference', 'directorate_name', 'area_name', 'description']);

        $this->assertSame(0, Ticket::query()->count());
    }

    public function test_topic_must_belong_to_the_chosen_category(): void
    {
        Livewire::test(ReportIssue::class)
            ->fillForm($this->validReport(['category' => TicketCategory::Software->value, 'topic' => TicketTopic::Aguacom->value]))
            ->call('submit')
            ->assertHasFormErrors(['topic']);
    }

    public function test_without_catalog_direccion_and_departamento_are_free_text(): void
    {
        Livewire::test(ReportIssue::class)
            ->fillForm($this->validReport())
            ->call('submit')
            ->assertHasNoFormErrors();

        $ticket = Ticket::query()->sole();
        $this->assertSame('Dirección de Operación', $ticket->directorate_label);
        $this->assertSame('Mantenimiento', $ticket->area);
        $this->assertNull($ticket->directorate_id);
    }

    public function test_with_catalog_departamento_list_depends_on_direccion(): void
    {
        $comercial = Directorate::factory()->create(['name' => 'Dirección Comercial']);
        $operacion = Directorate::factory()->create(['name' => 'Dirección de Operación']);
        $facturacion = Department::factory()->create(['name' => 'Facturación', 'directorate_id' => $comercial->id]);
        Department::factory()->create(['name' => 'Mantenimiento', 'directorate_id' => $operacion->id]);

        Livewire::test(ReportIssue::class)
            ->fillForm($this->validReport(['directorate_name' => null, 'area_name' => null]))
            ->fillForm(['directorate_id' => $comercial->id])
            // Only the chosen dirección's departamentos are offered.
            ->assertFormFieldExists('department_id', fn (Select $field) => array_values($field->getOptions()) === ['Facturación'])
            ->fillForm(['department_id' => $facturacion->id])
            ->call('submit')
            ->assertHasNoFormErrors();

        $ticket = Ticket::query()->sole();
        $this->assertTrue($ticket->directorate->is($comercial));
        $this->assertSame('Facturación', $ticket->area);
    }

    public function test_departamento_must_belong_to_the_chosen_direccion(): void
    {
        $comercial = Directorate::factory()->create();
        $operacion = Directorate::factory()->create();
        Department::factory()->create(['directorate_id' => $comercial->id]);
        $foreign = Department::factory()->create(['directorate_id' => $operacion->id]);

        Livewire::test(ReportIssue::class)
            ->fillForm($this->validReport(['directorate_name' => null, 'area_name' => null]))
            ->fillForm(['directorate_id' => $comercial->id])
            ->set('data.department_id', $foreign->id)
            ->call('submit')
            ->assertHasFormErrors(['department_id']);
    }

    public function test_departamento_not_listed_can_be_typed(): void
    {
        $comercial = Directorate::factory()->create();
        Department::factory()->create(['directorate_id' => $comercial->id]);

        Livewire::test(ReportIssue::class)
            ->fillForm($this->validReport(['directorate_name' => null, 'area_name' => 'Ventanilla 3']))
            ->fillForm(['directorate_id' => $comercial->id])
            ->call('submit')
            ->assertHasNoFormErrors();

        $ticket = Ticket::query()->sole();
        $this->assertTrue($ticket->directorate->is($comercial));
        $this->assertSame('Ventanilla 3', $ticket->area);
    }

    public function test_directorate_is_required_when_catalog_exists(): void
    {
        Directorate::factory()->create();

        Livewire::test(ReportIssue::class)
            ->fillForm($this->validReport(['directorate_name' => null]))
            ->call('submit')
            ->assertHasFormErrors(['directorate_id']);
    }

    public function test_honeypot_submissions_are_discarded(): void
    {
        Livewire::test(ReportIssue::class)
            ->fillForm($this->validReport(['website' => 'http://spam.example']))
            ->call('submit')
            ->assertSet('folio', 'TK-00000');

        $this->assertSame(0, Ticket::query()->count());
    }

    public function test_rate_limits_reports_per_visitor(): void
    {
        $component = Livewire::test(ReportIssue::class);

        for ($i = 0; $i < ReportIssue::RATE_LIMIT + 1; $i++) {
            $component->set('folio', null)->fillForm($this->validReport())->call('submit');
        }

        $this->assertSame(ReportIssue::RATE_LIMIT, Ticket::query()->count());
        $component->assertNotified('Demasiados reportes');
    }
}
