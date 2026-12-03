<?php

namespace App\Filament\Widgets\Reports;

use App\Support\Reports\Duration;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReportStats extends StatsOverviewWidget
{
    use ReadsReportFilters;

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $report = $this->report();
        $now = $report->summary();
        $before = $report->previous()->summary();
        $timeline = $report->timeline();

        return [
            Stat::make('Recibidos', $now['received'])
                ->description(self::delta($now['received'], $before['received'], 'tickets'))
                ->descriptionIcon(self::trendIcon($now['received'], $before['received']))
                ->color('info')
                ->chart($timeline['received']),
            Stat::make('Resueltos', $now['resolved'])
                ->description(self::delta($now['resolved'], $before['resolved'], 'tickets'))
                ->descriptionIcon(self::trendIcon($now['resolved'], $before['resolved']))
                ->color('success')
                ->chart($timeline['resolved']),
            Stat::make('Pendientes ahora', $now['backlog'])
                ->description("{$now['received_still_open']} de los recibidos en el periodo siguen abiertos · {$now['not_taken']} sin tomar")
                ->color($now['backlog'] > 0 ? 'warning' : 'gray'),
            Stat::make('Espera promedio', Duration::human($now['wait_avg']))
                ->description('Hasta que un técnico lo toma · mediana '.Duration::human($now['wait_median']).' · antes '.Duration::human($before['wait_avg']))
                ->color(self::timeColor($now['wait_avg'], $before['wait_avg'])),
            Stat::make('Tiempo de solución promedio', Duration::human($now['resolution_avg']))
                ->description('Del reporte a resuelto · mediana '.Duration::human($now['resolution_median']).' · antes '.Duration::human($before['resolution_avg']))
                ->color(self::timeColor($now['resolution_avg'], $before['resolution_avg'])),
            Stat::make('Atención promedio', Duration::human($now['attention_avg']))
                ->description('De que se toma a que se resuelve')
                ->color('gray'),
            Stat::make('Cumplimiento de metas', $now['compliance'] === null ? '-' : $now['compliance'].' %')
                ->description('Resueltos dentro del tiempo meta de su urgencia'.($before['compliance'] !== null ? " · antes {$before['compliance']} %" : ''))
                ->color(match (true) {
                    $now['compliance'] === null => 'gray',
                    $now['compliance'] >= 90 => 'success',
                    $now['compliance'] >= 70 => 'warning',
                    default => 'danger',
                }),
            Stat::make('Sin clasificar', $now['unclassified'])
                ->description('Recibidos sin urgencia asignada: no cuentan para el cumplimiento')
                ->color($now['unclassified'] > 0 ? 'warning' : 'gray'),
            Stat::make('Tasa de resolución', $now['received'] ? round(($now['received'] - $now['received_still_open']) / $now['received'] * 100).' %' : '-')
                ->description('De los recibidos en el periodo, cuántos ya se cerraron')
                ->color('gray'),
        ];
    }

    private static function delta(int $now, int $before, string $unit): string
    {
        $diff = $now - $before;

        if ($before === 0) {
            return $diff === 0 ? 'Igual que el periodo anterior' : "Periodo anterior: 0 {$unit}";
        }

        $pct = round($diff / $before * 100);

        return ($diff >= 0 ? '+' : '').$diff." ({$pct} %) vs periodo anterior";
    }

    private static function trendIcon(int $now, int $before): string
    {
        return match ($now <=> $before) {
            1 => 'heroicon-m-arrow-trending-up',
            -1 => 'heroicon-m-arrow-trending-down',
            default => 'heroicon-m-minus',
        };
    }

    /** Shorter than before is good. */
    private static function timeColor(?float $now, ?float $before): string
    {
        return match (true) {
            $now === null || $before === null => 'gray',
            $now <= $before => 'success',
            default => 'danger',
        };
    }
}
