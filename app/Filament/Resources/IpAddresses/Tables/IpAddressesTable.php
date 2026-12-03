<?php

namespace App\Filament\Resources\IpAddresses\Tables;

use App\Enums\IpStatus;
use App\Filament\Resources\Equipment\EquipmentResource;
use App\Filament\Resources\IpAddresses\IpAddressActions;
use App\Models\IpAddress;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class IpAddressesTable
{
    public static function configure(Table $table, bool $showNetwork = true): Table
    {
        return $table
            ->defaultSort('address_long')
            ->defaultPaginationPageOption(50)
            ->columns([
                TextColumn::make('address')
                    ->label('IP')
                    ->weight('bold')
                    ->fontFamily('mono')
                    ->copyable()
                    ->searchable()
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('address_long', $direction)),
                TextColumn::make('network.name')
                    ->label('Red')
                    ->visible($showNetwork)
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->sortable(),
                TextColumn::make('equipment.inventory_number')
                    ->label('Equipo')
                    ->url(fn (IpAddress $record) => $record->equipment_id
                        ? EquipmentResource::getUrl('view', ['record' => $record->equipment_id])
                        : null)
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('hostname')
                    ->label('Hostname')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('description')
                    ->label('Descripción')
                    ->placeholder('-')
                    ->limit(40)
                    ->searchable()
                    ->toggleable(),
                IconColumn::make('last_ping_ok')
                    ->label('Ping')
                    ->boolean()
                    ->trueIcon('heroicon-o-signal')
                    ->falseIcon('heroicon-o-signal-slash')
                    ->tooltip(fn (IpAddress $record) => $record->last_seen_at
                        ? 'Última respuesta: '.$record->last_seen_at->diffForHumans()
                        : 'Nunca ha respondido'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(IpStatus::class),
                SelectFilter::make('network_id')
                    ->label('Red')
                    ->relationship('network', 'name')
                    ->visible($showNetwork),
                TernaryFilter::make('last_ping_ok')
                    ->label('Respuesta a ping')
                    ->trueLabel('Responde')
                    ->falseLabel('No responde'),
            ])
            ->recordActions([
                IpAddressActions::assign(),
                IpAddressActions::release(),
                ActionGroup::make([
                    IpAddressActions::ping(),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    IpAddressActions::pingBulk(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
