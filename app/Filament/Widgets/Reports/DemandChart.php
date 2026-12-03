<?php

namespace App\Filament\Widgets\Reports;

use Filament\Widgets\ChartWidget;

/** When do reports arrive? Helps plan who covers which hours/days. */
class DemandChart extends ChartWidget
{
    use ReadsReportFilters;

    protected ?string $heading = '¿Cuándo llegan los reportes?';

    protected ?string $maxHeight = '280px';

    public ?string $filter = 'hour';

    protected function getFilters(): ?array
    {
        return ['hour' => 'Por hora', 'weekday' => 'Por día de la semana'];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $demand = $this->report()->demand();

        if ($this->filter === 'weekday') {
            return [
                'labels' => ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'],
                'datasets' => [['label' => 'Recibidos', 'data' => $demand['weekdays'], 'backgroundColor' => '#38bdf8']],
            ];
        }

        // Office hours only, unless something arrived outside them.
        $hours = $demand['hours'];
        $first = min(7, array_key_first(array_filter($hours)) ?? 7);
        $last = max(19, array_key_last(array_filter($hours)) ?? 19);
        $range = range($first, $last);

        return [
            'labels' => array_map(fn ($h) => sprintf('%02d:00', $h), $range),
            'datasets' => [['label' => 'Recibidos', 'data' => array_map(fn ($h) => $hours[$h], $range), 'backgroundColor' => '#38bdf8']],
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
