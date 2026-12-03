<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Enums\TicketStatus;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTickets extends ListRecords
{
    protected static string $resource = TicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Registrar ticket'),
        ];
    }

    public function getTabs(): array
    {
        $count = fn (array $statuses) => Ticket::query()->whereIn('status', $statuses)->count();

        return [
            'open' => Tab::make('Abiertos')
                ->badge($count(TicketStatus::open()))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', TicketStatus::open())),
            'new' => Tab::make('Nuevos')
                ->badge($count([TicketStatus::New]))
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', TicketStatus::New)),
            'in_progress' => Tab::make('En proceso')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [TicketStatus::InProgress, TicketStatus::Waiting])),
            'done' => Tab::make('Resueltos')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [TicketStatus::Resolved, TicketStatus::Closed])),
            'all' => Tab::make('Todos'),
        ];
    }
}
