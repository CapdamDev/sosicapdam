<?php

namespace App\Filament\Resources\Tickets\Schemas;

use App\Filament\Resources\Equipment\EquipmentResource;
use App\Models\Ticket;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TicketInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make(fn (Ticket $record) => "{$record->folio} · {$record->topic->getLabel()}")
                    ->description(fn (Ticket $record) => 'Reportado '.$record->created_at->translatedFormat('d/m/Y H:i').' ('.$record->created_at->diffForHumans().')')
                    ->columnSpan(2)
                    ->columns(2)
                    ->components([
                        TextEntry::make('category')->label('Tipo')->badge(),
                        TextEntry::make('topic')->label('Tema'),
                        TextEntry::make('requester_name')->label('Reporta')->weight('bold'),
                        TextEntry::make('requester.username')
                            ->label('Cuenta del reportante')
                            ->helperText('Recibe avisos cuando el ticket cambia de estado.')
                            ->visible(fn (Ticket $record) => $record->requester_user_id !== null),
                        TextEntry::make('formatted_access_code')
                            ->label('Código de acceso')
                            ->helperText('Con el folio, permite al usuario agregar este ticket a su cuenta. Dalo solo a quien reportó.')
                            ->copyable()
                            ->fontFamily('mono')
                            ->visible(fn (Ticket $record) => $record->requester_user_id === null && auth()->user()->can('update', $record)),
                        TextEntry::make('requester_phone')->label('Extensión o teléfono')->placeholder('-')->copyable(),
                        TextEntry::make('directorate_label')->label('Dirección')->placeholder('-'),
                        TextEntry::make('area')->label('Departamento')->placeholder('-'),
                        TextEntry::make('equipment_reference')->label('Equipo (como lo reportó)'),
                        TextEntry::make('equipment.inventory_number')
                            ->label('Equipo del inventario')
                            ->placeholder('Sin enlazar')
                            ->formatStateUsing(fn (Ticket $record) => trim("{$record->equipment->inventory_number} · {$record->equipment->hostname}", ' ·'))
                            ->url(fn (Ticket $record) => $record->equipment_id ? EquipmentResource::getUrl('view', ['record' => $record->equipment_id]) : null)
                            ->color('primary'),
                        TextEntry::make('equipment.assigned_to')
                            ->label('Responsable del equipo')
                            ->visible(fn (Ticket $record) => $record->equipment_id !== null)
                            ->placeholder('-'),
                        TextEntry::make('equipment_history')
                            ->label('Historial del equipo')
                            ->visible(fn (Ticket $record) => $record->equipment_id !== null)
                            ->state(function (Ticket $record): string {
                                $others = $record->equipment->tickets()->whereKeyNot($record->id)->count();

                                return $others === 0 ? 'Primer ticket de este equipo' : "{$others} ticket(s) anteriores — ver historial";
                            })
                            ->url(fn (Ticket $record) => $record->equipment_id
                                ? EquipmentResource::getUrl('view', ['record' => $record->equipment_id])
                                : null)
                            ->color(fn (Ticket $record) => $record->equipment?->tickets()->whereKeyNot($record->id)->exists() ? 'warning' : 'gray'),
                        TextEntry::make('description')->label('Descripción')->columnSpanFull()->prose(),
                    ]),
                Section::make('Atención')
                    ->columnSpan(1)
                    ->components([
                        TextEntry::make('priority')->label('Urgencia')->badge()->placeholder('Sin clasificar'),
                        TextEntry::make('status')->label('Estado')->badge(),
                        TextEntry::make('assignee.name')->label('Técnico')->placeholder('Sin asignar'),
                        TextEntry::make('taken_at')->label('Tomado')->since()->placeholder('-'),
                        TextEntry::make('resolved_at')->label('Resuelto')->dateTime('d/m/Y H:i')->placeholder('-'),
                        TextEntry::make('resolution')->label('Solución')->placeholder('-'),
                    ]),
            ]);
    }
}
