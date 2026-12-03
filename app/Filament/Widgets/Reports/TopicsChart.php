<?php

namespace App\Filament\Widgets\Reports;

use Filament\Widgets\ChartWidget;

class TopicsChart extends ChartWidget
{
    use ReadsReportFilters;

    protected ?string $heading = 'Reportes por tema';

    protected ?string $maxHeight = '280px';

    private const COLORS = ['#0ea5e9', '#22c55e', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6', '#94a3b8'];

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $topics = collect($this->report()->topics());
        $top = $topics->take(7);
        $rest = $topics->slice(7)->sum('received');

        $labels = $top->map(fn ($t) => $t['category'].': '.$t['topic'])->all();
        $data = $top->pluck('received')->all();

        if ($rest > 0) {
            $labels[] = 'Otros temas';
            $data[] = $rest;
        }

        return [
            'labels' => $labels,
            'datasets' => [['data' => $data, 'backgroundColor' => array_slice(self::COLORS, 0, count($data))]],
        ];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['x' => ['display' => false], 'y' => ['display' => false]], 'plugins' => ['legend' => ['position' => 'right']]];
    }
}
