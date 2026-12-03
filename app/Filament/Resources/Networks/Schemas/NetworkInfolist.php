<?php

namespace App\Filament\Resources\Networks\Schemas;

use App\Models\Network;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class NetworkInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Configuración')
                    ->columns(2)
                    ->columnSpan(2)
                    ->components([
                        TextEntry::make('cidr')->label('Segmento')->weight('bold')->copyable(),
                        TextEntry::make('vlan_id')->label('VLAN')->placeholder('-'),
                        TextEntry::make('gateway')->label('Puerta de enlace')->placeholder('-')->copyable(),
                        TextEntry::make('dns')
                            ->label('DNS')
                            ->state(fn (Network $record) => collect([$record->dns_primary, $record->dns_secondary])->filter()->implode(', '))
                            ->placeholder('-'),
                        TextEntry::make('mask')->label('Máscara')->state(fn (Network $record) => $record->subnet()->mask()),
                        TextEntry::make('wildcard')->label('Wildcard')->state(fn (Network $record) => $record->subnet()->wildcard()),
                        TextEntry::make('range')
                            ->label('Rango utilizable')
                            ->state(fn (Network $record) => "{$record->subnet()->firstHost()} – {$record->subnet()->lastHost()}"),
                        TextEntry::make('broadcast')->label('Broadcast')->state(fn (Network $record) => $record->subnet()->broadcast()),
                        TextEntry::make('location')->label('Ubicación')->placeholder('-'),
                        TextEntry::make('description')->label('Descripción')->placeholder('-'),
                    ]),
                Section::make('Ocupación')
                    ->columnSpan(1)
                    ->components([
                        TextEntry::make('usage_percent')
                            ->label('Uso')
                            ->state(fn (Network $record) => $record->usage()['percent_used'].'%')
                            ->size('lg')
                            ->weight('bold')
                            ->color(fn (Network $record) => match (true) {
                                $record->usage()['percent_used'] >= 90 => 'danger',
                                $record->usage()['percent_used'] >= 70 => 'warning',
                                default => 'success',
                            }),
                        TextEntry::make('usage_assigned')->label('Asignadas')->state(fn (Network $record) => $record->usage()['assigned']),
                        TextEntry::make('usage_reserved')->label('Reservadas')->state(fn (Network $record) => $record->usage()['reserved']),
                        TextEntry::make('usage_available')
                            ->label('Disponibles')
                            ->state(fn (Network $record) => "{$record->usage()['available']} de {$record->usage()['total']}"),
                        TextEntry::make('next_available')
                            ->label('Siguiente IP libre')
                            ->state(fn (Network $record) => $record->nextAvailableAddress())
                            ->placeholder('Red llena')
                            ->badge()
                            ->color('success')
                            ->copyable(),
                    ]),
            ]);
    }
}
