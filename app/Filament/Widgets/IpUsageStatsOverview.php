<?php

namespace App\Filament\Widgets;

use App\Enums\IpStatus;
use App\Models\IpAddress;
use App\Models\Network;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class IpUsageStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Direccionamiento IP';

    public static function canView(): bool
    {
        return auth()->user()?->can('networks.view') ?? false;
    }

    protected function getStats(): array
    {
        $networks = Network::all();
        $capacity = $networks->sum(fn (Network $network) => $network->subnet()->usableHosts());
        $assigned = IpAddress::query()->where('status', IpStatus::Assigned)->count();
        $reserved = IpAddress::query()->where('status', IpStatus::Reserved)->count();
        $available = max($capacity - $assigned - $reserved, 0);
        $percent = $capacity > 0 ? round(($assigned + $reserved) / $capacity * 100, 1) : 0;

        return [
            Stat::make('Redes registradas', $networks->count())
                ->icon('heroicon-o-globe-alt'),
            Stat::make('IPs asignadas', $assigned)
                ->description("{$reserved} reservadas")
                ->color('danger')
                ->icon('heroicon-o-link'),
            Stat::make('IPs disponibles', $available)
                ->description("de {$capacity} utilizables")
                ->color('success')
                ->icon('heroicon-o-signal'),
            Stat::make('Uso total', "{$percent}%")
                ->color($percent >= 90 ? 'danger' : ($percent >= 70 ? 'warning' : 'success'))
                ->icon('heroicon-o-chart-pie'),
        ];
    }
}
