<?php

namespace App\Filament\Resources\Equipment\RelationManagers;

use App\Enums\TicketStatus;
use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Equipment;
use App\Models\Ticket;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Read-only ticket history of a PC; each row opens the ticket. */
class TicketsRelationManager extends RelationManager
{
    protected static string $relationship = 'tickets';

    protected static ?string $title = 'Historial de tickets';

    protected static ?string $modelLabel = 'ticket';

    protected static ?string $pluralModelLabel = 'tickets';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        /** @var Equipment $ownerRecord */
        $count = $ownerRecord->tickets()->count();

        return $count > 0 ? (string) $count : null;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('folio')
            ->modifyQueryUsing(fn ($query) => $query->with(['assignee', 'department', 'directorate']))
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Ticket $record) => TicketResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('Este equipo no tiene tickets')
            ->columns([
                TextColumn::make('folio')->label('Folio')->weight('bold')->searchable(),
                TextColumn::make('created_at')->label('Fecha')->date('d/m/Y')->sortable()
                    ->description(fn (Ticket $record) => $record->created_at->diffForHumans()),
                TextColumn::make('topic')->label('Tema')
                    ->description(fn (Ticket $record) => str($record->description)->limit(70)),
                TextColumn::make('requester_first_name')
                    ->label('Reportó')
                    ->formatStateUsing(fn (Ticket $record) => $record->requester_name)
                    ->searchable(['requester_first_name', 'requester_last_name']),
                TextColumn::make('priority')->label('Urgencia')->badge()->placeholder('Sin clasificar'),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('assignee.name')->label('Técnico')->placeholder('Sin asignar'),
                TextColumn::make('resolution')->label('Solución')->limit(60)->placeholder('-')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(TicketStatus::class),
            ]);
    }
}
