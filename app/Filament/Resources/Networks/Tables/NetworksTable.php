<?php

namespace App\Filament\Resources\Networks\Tables;

use App\Enums\IpStatus;
use App\Models\Network;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class NetworksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount([
                'ipAddresses as used_count' => fn ($q) => $q->where('status', '!=', IpStatus::Available),
            ]))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->weight('bold')
                    ->description(fn (Network $record) => $record->location)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('cidr')
                    ->label('Segmento')
                    ->copyable()
                    ->searchable(['network_address']),
                TextColumn::make('gateway')
                    ->label('Puerta de enlace')
                    ->placeholder('-'),
                TextColumn::make('vlan_id')
                    ->label('VLAN')
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('used_count')
                    ->label('Ocupación')
                    ->badge()
                    ->formatStateUsing(function (Network $record): string {
                        $total = $record->subnet()->usableHosts();

                        return "{$record->used_count} / {$total}";
                    })
                    ->color(function (Network $record): string {
                        $total = $record->subnet()->usableHosts();
                        $percent = $total > 0 ? $record->used_count / $total * 100 : 0;

                        return match (true) {
                            $percent >= 90 => 'danger',
                            $percent >= 70 => 'warning',
                            default => 'success',
                        };
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
