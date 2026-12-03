<?php

namespace App\Filament\Resources\Tickets\Tables;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Filament\Resources\Tickets\TicketActions;
use App\Models\Ticket;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['assignee', 'department', 'directorate', 'equipment']))
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->columns([
                TextColumn::make('folio')
                    ->label('Folio')
                    ->weight('bold')
                    ->searchable()
                    ->description(fn (Ticket $record) => $record->created_at->diffForHumans()),
                TextColumn::make('priority')
                    ->label('Urgencia')
                    ->badge()
                    ->placeholder('Sin clasificar')
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderByRaw(
                        "FIELD(priority, 'urgent', 'high', 'medium', 'low') ".($direction === 'asc' ? 'desc' : 'asc')
                    )),
                TextColumn::make('topic')
                    ->label('Tema')
                    ->description(fn (Ticket $record) => $record->category->getLabel()),
                TextColumn::make('requester_first_name')
                    ->label('Reporta')
                    ->formatStateUsing(fn (Ticket $record) => $record->requester_name)
                    ->description(fn (Ticket $record) => collect([$record->area, $record->directorate_label])->filter()->implode(' · '))
                    // Finds tickets the person reported and tickets of PCs they are Responsable of.
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q
                        ->whereRaw("CONCAT_WS(' ', requester_first_name, requester_last_name) LIKE ?", ["%{$search}%"])
                        ->orWhere('area_name', 'like', "%{$search}%")
                        ->orWhere('directorate_name', 'like', "%{$search}%")
                        ->orWhereHas('equipment', fn (Builder $e) => $e->where('assigned_to', 'like', "%{$search}%")))),
                TextColumn::make('equipment_reference')
                    ->label('Equipo')
                    ->description(fn (Ticket $record) => $record->equipment
                        ? trim("{$record->equipment->inventory_number} · {$record->equipment->assigned_to}", ' ·')
                        : null)
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q
                        ->where('equipment_reference', 'like', "%{$search}%")
                        ->orWhereHas('equipment', fn (Builder $e) => $e
                            ->where('hostname', 'like', "%{$search}%")
                            ->orWhere('inventory_number', 'like', "%{$search}%")
                            ->orWhere('serial_number', 'like', "%{$search}%"))))
                    ->toggleable(),
                TextColumn::make('description')
                    ->label('Descripción')
                    ->limit(60)
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge(),
                TextColumn::make('assignee.name')
                    ->label('Técnico')
                    ->placeholder('Sin asignar'),
            ])
            ->filters([
                SelectFilter::make('category')->label('Tipo')->options(TicketCategory::class),
                SelectFilter::make('directorate_id')->label('Dirección')->relationship('directorate', 'name')->preload(),
                SelectFilter::make('priority')->label('Urgencia')->options(TicketPriority::class)->multiple(),
                SelectFilter::make('assigned_to')
                    ->label('Técnico')
                    ->options(fn () => User::permission('tickets.update')->orderBy('name')->pluck('name', 'id')),
                Filter::make('mine')
                    ->label('Solo mis tickets')
                    ->query(fn (Builder $query) => $query->where('assigned_to', auth()->id()))
                    ->toggle(),
                Filter::make('unclassified')
                    ->label('Sin clasificar')
                    ->query(fn (Builder $query) => $query->whereNull('priority'))
                    ->toggle(),
            ])
            ->recordActions([
                TicketActions::take(),
                TicketActions::classify(),
                ActionGroup::make([
                    TicketActions::resolve(),
                    ViewAction::make(),
                    EditAction::make(),
                ]),
            ]);
    }
}
