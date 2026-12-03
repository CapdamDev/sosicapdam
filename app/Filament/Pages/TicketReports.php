<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\Reports;
use App\Models\Directorate;
use App\Models\User;
use App\Support\Reports\ReportPeriod;
use App\Support\Reports\TicketReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Support metrics for the Jefe de Sistemas: volume, waiting and solving
 * times, compliance with urgency targets and rankings, for a week,
 * fortnight, month, quarter, year or custom range. All widgets read the
 * same filters through TicketReport::fromFilters().
 */
class TicketReports extends Dashboard
{
    use HasFiltersForm;

    protected static string $routePath = 'reportes';

    protected static ?string $title = 'Reportes de soporte';

    protected static ?string $navigationLabel = 'Reportes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Soporte';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('tickets.reports') ?? false;
    }

    public function getSubheading(): string|Htmlable|null
    {
        $report = TicketReport::fromFilters($this->filters);

        return $report->period->label().' · comparado con '.$report->period->previous()->label();
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('period')
                ->label('Periodo')
                ->options(ReportPeriod::TYPES)
                ->default('month')
                ->selectablePlaceholder(false),
            DatePicker::make('date')
                ->label('Fecha dentro del periodo')
                ->helperText('Cualquier día del periodo que quieres ver.')
                ->default(fn () => today()->toDateString())
                ->maxDate(today()->addYear())
                ->hidden(fn (Get $get) => $get('period') === 'custom'),
            DatePicker::make('from')
                ->label('Desde')
                ->default(fn () => today()->startOfMonth()->toDateString())
                ->visible(fn (Get $get) => $get('period') === 'custom'),
            DatePicker::make('to')
                ->label('Hasta')
                ->default(fn () => today()->toDateString())
                ->visible(fn (Get $get) => $get('period') === 'custom'),
            Select::make('assigned_to')
                ->label('Técnico')
                ->placeholder('Todos')
                ->options(fn () => User::permission('tickets.update')->orderBy('name')->pluck('name', 'id')),
            Select::make('category')
                ->label('Tipo')
                ->placeholder('Todos')
                ->options(TicketReport::categoryOptions()),
            Select::make('directorate_id')
                ->label('Dirección')
                ->placeholder('Todas')
                ->options(fn () => Directorate::query()->orderBy('name')->pluck('name', 'id'))
                ->visible(fn () => Directorate::query()->exists()),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('previous')
                ->label('Anterior')
                ->icon('heroicon-o-chevron-left')
                ->color('gray')
                ->action(fn () => $this->move(-1)),
            Action::make('next')
                ->label('Siguiente')
                ->icon('heroicon-o-chevron-right')
                ->iconPosition('after')
                ->color('gray')
                ->action(fn () => $this->move(1)),
            Action::make('export')
                ->label('Exportar CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->action(fn () => $this->export()),
        ];
    }

    /** Jumps to the previous / next period of the same kind. */
    public function move(int $direction): void
    {
        $period = TicketReport::fromFilters($this->filters)->period;
        $target = $direction < 0 ? $period->previous() : $period->next();

        $this->filters = [
            ...($this->filters ?? []),
            'date' => $target->start->toDateString(),
            'from' => $target->start->toDateString(),
            'to' => $target->end->toDateString(),
        ];
        $this->getFiltersForm()->fill($this->filters);
        session()->put($this->getFiltersSessionKey(), $this->filters);
    }

    public function export(): StreamedResponse
    {
        $report = TicketReport::fromFilters($this->filters);
        $rows = $report->exportRows();
        $name = 'tickets_'.$report->period->start->format('Ymd').'-'.$report->period->end->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel opens accents correctly

            if ($rows !== []) {
                fputcsv($out, array_keys($rows[0]));
            }

            foreach ($rows as $row) {
                fputcsv($out, $row);
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function getWidgets(): array
    {
        return [
            Reports\ReportStats::class,
            Reports\TimelineChart::class,
            Reports\TechnicianRanking::class,
            Reports\PriorityTable::class,
            Reports\TopicsChart::class,
            Reports\TopicRanking::class,
            Reports\DemandChart::class,
            Reports\AreaRanking::class,
            Reports\EquipmentRanking::class,
            Reports\OldestOpenTickets::class,
        ];
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 2];
    }
}
