<?php

namespace App\Filament\Widgets\Reports;

use Filament\Widgets\ChartWidget;

class TimelineChart extends ChartWidget
{
    use ReadsReportFilters;

    protected ?string $heading = 'Recibidos vs resueltos';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public function getDescription(): ?string
    {
        return match ($this->report()->period->bucket()) {
            'day' => 'Por día',
            'week' => 'Por semana',
            default => 'Por mes',
        };
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $timeline = $this->report()->timeline();

        return [
            'labels' => $timeline['labels'],
            'datasets' => [
                ['label' => 'Recibidos', 'data' => $timeline['received'], 'backgroundColor' => '#38bdf8', 'borderColor' => '#0ea5e9'],
                ['label' => 'Resueltos', 'data' => $timeline['resolved'], 'backgroundColor' => '#4ade80', 'borderColor' => '#22c55e'],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
