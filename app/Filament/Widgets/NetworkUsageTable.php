<?php

namespace App\Filament\Widgets;

use App\Enums\IpStatus;
use App\Filament\Resources\Networks\NetworkResource;
use App\Models\Network;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class NetworkUsageTable extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Ocupación por red';

    public static function canView(): bool
    {
        return auth()->user()?->can('networks.view') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Network::query()->withCount([
                'ipAddresses as used_count' => fn ($q) => $q->where('status', '!=', IpStatus::Available),
            ]))
            ->paginated(false)
            ->recordUrl(fn (Network $record) => NetworkResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('name')->label('Red')->weight('bold'),
                TextColumn::make('cidr')->label('Segmento'),
                TextColumn::make('vlan_id')->label('VLAN')->placeholder('-'),
                TextColumn::make('used_count')->label('En uso'),
                TextColumn::make('capacity')
                    ->label('Utilizables')
                    ->state(fn (Network $record) => $record->subnet()->usableHosts()),
                TextColumn::make('percent')
                    ->label('Ocupación')
                    ->badge()
                    ->state(function (Network $record): string {
                        $capacity = $record->subnet()->usableHosts();

                        return ($capacity > 0 ? round($record->used_count / $capacity * 100, 1) : 0).'%';
                    })
                    ->color(fn (string $state) => match (true) {
                        (float) $state >= 90 => 'danger',
                        (float) $state >= 70 => 'warning',
                        default => 'success',
                    }),
            ]);
    }
}
