<?php

namespace App\Filament\Widgets\Reports;

use App\Filament\Resources\Equipment\EquipmentResource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class EquipmentRanking extends TableWidget
{
    use ReadsReportFilters;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Equipos con más reportes')
            ->description('Solo tickets ligados a un equipo del inventario.')
            ->records(fn () => $this->report()->equipment())
            ->paginated([10, 25])
            ->defaultPaginationPageOption(10)
            ->recordUrl(fn (array $record) => EquipmentResource::getUrl('view', ['record' => $record['equipment_id']]))
            ->emptyStateHeading('Ningún ticket ligado a equipos')
            ->columns([
                TextColumn::make('inventory_number')->label('Equipo')->weight('bold')
                    ->description(fn (array $record) => trim(($record['hostname'] ?? '').' · '.($record['assigned_to'] ?? ''), ' ·')),
                TextColumn::make('received')->label('Reportes')->numeric(),
                TextColumn::make('topics')->label('Temas')->limit(40),
            ]);
    }
}
