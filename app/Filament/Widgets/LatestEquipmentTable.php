<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Equipment\EquipmentResource;
use App\Models\Equipment;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestEquipmentTable extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Últimos equipos registrados';

    public static function canView(): bool
    {
        return auth()->user()?->can('equipment.view') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Equipment::query()->with(['department', 'ipAddresses'])->latest()->limit(8))
            ->paginated(false)
            ->recordUrl(fn (Equipment $record) => EquipmentResource::getUrl('view', ['record' => $record]))
            ->headerActions([
                Action::make('all')
                    ->label('Ver inventario completo')
                    ->link()
                    ->url(EquipmentResource::getUrl()),
            ])
            ->columns([
                TextColumn::make('inventory_number')->label('Inventario')->weight('bold'),
                TextColumn::make('type')->label('Tipo')->badge()->color('gray'),
                TextColumn::make('brand')
                    ->label('Equipo')
                    ->formatStateUsing(fn ($record) => trim("{$record->brand} {$record->model}")),
                TextColumn::make('hostname')->label('Hostname'),
                TextColumn::make('ipAddresses.address')->label('IP')->badge()->color('info')->placeholder('-'),
                TextColumn::make('department.name')->label('Departamento'),
                TextColumn::make('status')->label('Estado')->badge(),
            ]);
    }
}
