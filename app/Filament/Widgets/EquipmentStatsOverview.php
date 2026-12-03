<?php

namespace App\Filament\Widgets;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EquipmentStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Inventario de equipos';

    public static function canView(): bool
    {
        return auth()->user()?->can('equipment.view') ?? false;
    }

    protected function getStats(): array
    {
        $byStatus = Equipment::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $expiredWarranty = Equipment::query()
            ->where('status', '!=', EquipmentStatus::Retired)
            ->whereDate('warranty_expires_at', '<', today())
            ->count();

        return [
            Stat::make('Total de equipos', $byStatus->sum())
                ->description('Sin contar eliminados')
                ->icon('heroicon-o-computer-desktop'),
            Stat::make('En uso', $byStatus[EquipmentStatus::Active->value] ?? 0)
                ->color('success')
                ->icon('heroicon-o-check-circle'),
            Stat::make('En reparación', $byStatus[EquipmentStatus::InRepair->value] ?? 0)
                ->color('warning')
                ->icon('heroicon-o-wrench-screwdriver'),
            Stat::make('Garantía vencida', $expiredWarranty)
                ->description('Equipos no dados de baja')
                ->color($expiredWarranty > 0 ? 'danger' : 'gray')
                ->icon('heroicon-o-shield-exclamation'),
        ];
    }
}
