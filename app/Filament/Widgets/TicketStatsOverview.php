<?php

namespace App\Filament\Widgets;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TicketStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected ?string $heading = 'Tickets de soporte';

    protected ?string $pollingInterval = '30s';

    public static function canView(): bool
    {
        return auth()->user()?->can('tickets.view') ?? false;
    }

    protected function getStats(): array
    {
        $open = Ticket::query()->whereIn('status', TicketStatus::open());

        $new = (clone $open)->where('status', TicketStatus::New)->count();
        $unclassified = (clone $open)->whereNull('priority')->count();
        $urgent = (clone $open)->whereIn('priority', [TicketPriority::Urgent, TicketPriority::High])->count();
        $resolvedToday = Ticket::query()->whereDate('resolved_at', today())->count();
        $url = TicketResource::getUrl();

        return [
            Stat::make('Nuevos', $new)
                ->description('Sin que nadie los tome')
                ->color($new > 0 ? 'danger' : 'gray')
                ->icon('heroicon-o-inbox-arrow-down')
                ->url($url),
            Stat::make('Sin clasificar', $unclassified)
                ->description('Abiertos sin urgencia asignada')
                ->color($unclassified > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-flag')
                ->url($url),
            Stat::make('Urgentes y altos', $urgent)
                ->description('Abiertos')
                ->color($urgent > 0 ? 'danger' : 'gray')
                ->icon('heroicon-o-fire')
                ->url($url),
            Stat::make('Resueltos hoy', $resolvedToday)
                ->color('success')
                ->icon('heroicon-o-check-circle'),
        ];
    }
}
