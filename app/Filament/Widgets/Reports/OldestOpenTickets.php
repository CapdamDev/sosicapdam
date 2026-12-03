<?php

namespace App\Filament\Widgets\Reports;

use App\Enums\TicketStatus;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Open right now (any period), oldest first: what's been waiting too long. */
class OldestOpenTickets extends TableWidget
{
    use ReadsReportFilters;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Abiertos más antiguos')
            ->description('Pendientes en este momento, sin importar el periodo.')
            ->query(fn () => $this->report()->filtered(Ticket::query())
                ->whereIn('status', TicketStatus::open())
                ->with('assignee')
                ->oldest())
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->recordUrl(fn (Ticket $record) => TicketResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('No hay tickets abiertos')
            ->columns([
                TextColumn::make('folio')->label('Folio')->weight('bold')->description(fn (Ticket $record) => $record->topic->getLabel()),
                TextColumn::make('created_at')->label('Antigüedad')->since()->description(fn (Ticket $record) => $record->created_at->format('d/m/Y H:i')),
                TextColumn::make('priority')->label('Urgencia')->badge()->placeholder('Sin clasificar'),
                TextColumn::make('assignee.name')->label('Técnico')->placeholder('Sin tomar'),
            ]);
    }
}
