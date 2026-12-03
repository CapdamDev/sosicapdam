<?php

namespace App\Filament\Widgets\Reports;

use App\Support\Reports\Duration;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PriorityTable extends TableWidget
{
    use ReadsReportFilters;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Por urgencia')
            ->description('Meta = tiempo máximo del reporte a resuelto.')
            ->records(fn () => $this->report()->priorities())
            ->paginated(false)
            ->columns([
                TextColumn::make('priority')->label('Urgencia')->badge()->color(fn (array $record) => $record['color']),
                TextColumn::make('received')->label('Recibidos')->numeric(),
                TextColumn::make('resolved')->label('Resueltos')->numeric(),
                TextColumn::make('target')->label('Meta'),
                TextColumn::make('resolution_avg')->label('Solución prom.')->formatStateUsing(fn ($state) => Duration::human($state))->placeholder('-'),
                TextColumn::make('compliance')->label('Cumplimiento')->suffix(' %')->placeholder('-'),
            ]);
    }
}
