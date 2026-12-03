<?php

namespace App\Filament\Resources\Equipment\Schemas;

use App\Models\Equipment;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EquipmentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Identificación')
                    ->columns(2)
                    ->components([
                        TextEntry::make('inventory_number')->label('No. de inventario')->weight('bold')->copyable(),
                        TextEntry::make('serial_number')->label('No. de serie')->placeholder('-')->copyable(),
                        TextEntry::make('type')->label('Tipo')->badge(),
                        TextEntry::make('status')->label('Estado')->badge(),
                        TextEntry::make('brand')->label('Marca')->placeholder('-'),
                        TextEntry::make('model')->label('Modelo')->placeholder('-'),
                    ]),
                Section::make('Ubicación y resguardo')
                    ->columns(2)
                    ->components([
                        TextEntry::make('site')->label('Sede')->placeholder('-'),
                        TextEntry::make('department.name')->label('Departamento')->placeholder('-'),
                        TextEntry::make('assigned_to')->label('Responsable')->placeholder('-'),
                        TextEntry::make('purchase_date')->label('Fecha de compra')->date('d/m/Y')->placeholder('-'),
                        TextEntry::make('warranty_expires_at')
                            ->label('Garantía hasta')
                            ->date('d/m/Y')
                            ->placeholder('-')
                            ->color(fn (Equipment $record) => $record->warranty_expires_at?->isPast() ? 'danger' : null),
                    ]),
                Section::make('Especificaciones y red')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('processor')->label('Procesador')->placeholder('-'),
                        TextEntry::make('ram_gb')->label('RAM')->suffix(' GB')->placeholder('-'),
                        TextEntry::make('storage')->label('Almacenamiento')->placeholder('-'),
                        TextEntry::make('operating_system')->label('Sistema operativo')->placeholder('-'),
                        TextEntry::make('hostname')->label('Hostname')->placeholder('-')->copyable(),
                        TextEntry::make('mac_address')->label('Dirección MAC')->placeholder('-')->copyable(),
                        TextEntry::make('ipAddresses.address')
                            ->label('Direcciones IP asignadas')
                            ->badge()
                            ->color('info')
                            ->placeholder('Sin IP asignada'),
                    ]),
                TextEntry::make('notes')->label('Notas')->placeholder('-')->columnSpanFull(),
                TextEntry::make('deleted_at')
                    ->label('Eliminado el')
                    ->dateTime('d/m/Y H:i')
                    ->color('danger')
                    ->visible(fn (Equipment $record): bool => $record->trashed()),
            ]);
    }
}
