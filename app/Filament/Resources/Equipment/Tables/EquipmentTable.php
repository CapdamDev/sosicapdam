<?php

namespace App\Filament\Resources\Equipment\Tables;

use App\Enums\EquipmentStatus;
use App\Enums\EquipmentType;
use App\Models\Equipment;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class EquipmentTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('tickets'))
            ->defaultSort('inventory_number')
            ->columns([
                TextColumn::make('inventory_number')
                    ->label('Inventario')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('brand')
                    ->label('Equipo')
                    ->formatStateUsing(fn ($record) => trim("{$record->brand} {$record->model}"))
                    ->description(fn ($record) => $record->processor)
                    ->searchable(['brand', 'model']),
                TextColumn::make('hostname')
                    ->label('Hostname')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('ipAddresses.address')
                    ->label('IP')
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),
                TextColumn::make('department.name')
                    ->label('Departamento')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('site')
                    ->label('Sede')
                    ->sortable()
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('assigned_to')
                    ->label('Responsable')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->sortable(),
                TextColumn::make('tickets_count')
                    ->label('Tickets')
                    ->badge()
                    ->color(fn (int $state) => match (true) {
                        $state >= 5 => 'danger',
                        $state >= 2 => 'warning',
                        $state > 0 => 'info',
                        default => 'gray',
                    })
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('serial_number')
                    ->label('No. de serie')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('mac_address')
                    ->label('MAC')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ram_gb')
                    ->label('RAM')
                    ->suffix(' GB')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('operating_system')
                    ->label('Sistema operativo')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('warranty_expires_at')
                    ->label('Garantía')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color(fn ($state) => $state?->isPast() ? 'danger' : null)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipo')
                    ->options(EquipmentType::class)
                    ->multiple(),
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(EquipmentStatus::class)
                    ->multiple(),
                SelectFilter::make('department_id')
                    ->label('Departamento')
                    ->relationship('department', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('site')
                    ->label('Sede')
                    ->options(fn () => Equipment::query()->whereNotNull('site')->distinct()->orderBy('site')->pluck('site', 'site')->all()),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
