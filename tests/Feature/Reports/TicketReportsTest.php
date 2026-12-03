<?php

namespace Tests\Feature\Reports;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\TicketTopic;
use App\Filament\Pages\TicketReports;
use App\Filament\Widgets\Reports;
use App\Models\Equipment;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Reports\TicketReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TicketReportsTest extends TestCase
{
    use RefreshDatabase;

    private const FILTERS = ['period' => 'month', 'date' => '2026-11-10'];

    protected function setUp(): void
    {
        parent::setUp();
        TicketReport::flushCache();
    }

    /** A resolved ticket: reported at $created, taken after $waitMin, resolved $workMin later. */
    private function resolved(User $tech, string $created, int $waitMin, int $workMin, ?TicketPriority $priority = TicketPriority::Medium, array $extra = []): Ticket
    {
        $at = CarbonImmutable::parse($created);
        $ticket = Ticket::factory()->make(['priority' => $priority, ...$extra]);
        $ticket->forceFill([
            'assigned_to' => $tech->id,
            'status' => TicketStatus::Resolved,
            'resolution' => 'ok',
            'created_at' => $at,
            'taken_at' => $at->addMinutes($waitMin),
            'resolved_at' => $at->addMinutes($waitMin + $workMin),
        ])->save();

        return $ticket;
    }

    public function test_summary_measures_wait_solution_and_compliance(): void
    {
        $ana = User::factory()->create(['name' => 'Ana']);
        // Medium target is 24 h.
        $this->resolved($ana, '2026-11-03 09:00', 30, 90);            // 2 h total: on target
        $this->resolved($ana, '2026-11-04 09:00', 60, 60 * 29);       // 30 h: misses target
        $this->resolved($ana, '2026-11-05 09:00', 0, 30, null);       // unclassified: not counted for compliance
        Ticket::factory()->create(['created_at' => '2026-11-20 10:00']); // still open, never taken
        $this->resolved($ana, '2026-10-20 09:00', 10, 10);            // previous month

        $summary = TicketReport::fromFilters(self::FILTERS)->summary();

        $this->assertSame(4, $summary['received']);
        $this->assertSame(3, $summary['resolved']);
        $this->assertSame(1, $summary['not_taken']);
        $this->assertSame(2, $summary['unclassified']); // the open one has no urgency either
        $this->assertEqualsWithDelta(30 * 60, $summary['wait_avg'], 1);            // (30 + 60 + 0) / 3 minutes
        $this->assertEqualsWithDelta((120 + 1800 + 30) * 60 / 3, $summary['resolution_avg'], 1);
        $this->assertEquals(50.0, $summary['compliance']);
    }

    public function test_filters_and_technician_ranking(): void
    {
        $ana = User::factory()->create(['name' => 'Ana']);
        $beto = User::factory()->create(['name' => 'Beto']);
        $this->resolved($ana, '2026-11-03 09:00', 10, 60, TicketPriority::Medium, ['topic' => TicketTopic::Printer, 'category' => TicketCategory::General]);
        $this->resolved($beto, '2026-11-03 10:00', 10, 30, TicketPriority::Medium, ['topic' => TicketTopic::Programming, 'category' => TicketCategory::Software]);
        $this->resolved($beto, '2026-11-04 10:00', 10, 30, TicketPriority::Medium, ['topic' => TicketTopic::Password, 'category' => TicketCategory::Software]);
        Ticket::factory()->create(['created_at' => '2026-11-04 10:00'])->take($ana);

        $ranking = TicketReport::fromFilters(self::FILTERS)->technicians();
        $this->assertSame(['Beto', 'Ana'], array_column($ranking, 'name'));
        $this->assertSame([2, 1], array_column($ranking, 'resolved'));
        $this->assertSame(1, $ranking[1]['open']);

        $software = TicketReport::fromFilters([...self::FILTERS, 'category' => TicketCategory::Software->value])->summary();
        $this->assertSame(2, $software['resolved']);

        $onlyAna = TicketReport::fromFilters([...self::FILTERS, 'assigned_to' => $ana->id])->summary();
        $this->assertSame(1, $onlyAna['resolved']);
    }

    public function test_equipment_and_topic_rankings(): void
    {
        $tech = User::factory()->create();
        $pc = Equipment::factory()->create(['inventory_number' => 'CAP-00077']);
        foreach (range(1, 3) as $i) {
            $this->resolved($tech, "2026-11-0{$i} 09:00", 5, 5, TicketPriority::Low, ['topic' => TicketTopic::Printer, 'category' => TicketCategory::General, 'equipment_id' => $pc->id]);
        }
        $this->resolved($tech, '2026-11-06 09:00', 5, 5, TicketPriority::Low, ['topic' => TicketTopic::Email, 'category' => TicketCategory::Software]);

        $report = TicketReport::fromFilters(self::FILTERS);

        $this->assertSame('CAP-00077', $report->equipment()[0]['inventory_number']);
        $this->assertSame(3, $report->equipment()[0]['received']);
        $this->assertSame('Impresora o escáner', $report->topics()[0]['topic']);
        $this->assertEquals(75.0, $report->topics()[0]['share']);
    }

    public function test_only_users_with_the_reports_permission_can_open_it(): void
    {
        $this->actingAsRole('Técnico');
        $this->get(TicketReports::getUrl())->assertForbidden();

        $this->actingAsRole('Administrador');
        $this->get(TicketReports::getUrl())->assertOk()->assertSee('Reportes de soporte');
    }

    public function test_every_widget_renders_with_data(): void
    {
        $this->actingAsRole('Administrador');
        $tech = User::factory()->create(['name' => 'Ana']);
        $this->resolved($tech, '2026-11-03 09:00', 10, 60, TicketPriority::Urgent, ['equipment_id' => Equipment::factory()->create()->id]);
        Ticket::factory()->create(['created_at' => '2026-11-20 10:00']);

        foreach ([Reports\ReportStats::class, Reports\TimelineChart::class, Reports\TopicsChart::class, Reports\DemandChart::class,
            Reports\PriorityTable::class, Reports\TechnicianRanking::class, Reports\TopicRanking::class,
            Reports\AreaRanking::class, Reports\EquipmentRanking::class, Reports\OldestOpenTickets::class] as $widget) {
            Livewire::test($widget, ['pageFilters' => self::FILTERS])->assertOk();
        }

        Livewire::test(Reports\TechnicianRanking::class, ['pageFilters' => self::FILTERS])->assertSee('Ana');
    }

    public function test_navigation_and_csv_export(): void
    {
        $this->actingAsRole('Administrador');
        $tech = User::factory()->create();
        $ticket = $this->resolved($tech, '2026-11-03 09:00', 10, 60);

        Livewire::test(TicketReports::class)
            ->set('filters', self::FILTERS)
            ->callAction('previous')
            ->assertSet('filters.date', '2026-10-01')
            ->callAction('next')
            ->callAction('next')
            ->assertSet('filters.date', '2026-12-01');

        $csv = Livewire::test(TicketReports::class)->set('filters', self::FILTERS)->callAction('export')->effects['download'] ?? null;
        $this->assertNotNull($csv);
        $content = base64_decode($csv['content']);
        $this->assertStringContainsString('Folio,Reportado', $content);
        $this->assertStringContainsString($ticket->folio, $content);
        $this->assertStringContainsString(',70', $content); // Solución (min)
    }
}
