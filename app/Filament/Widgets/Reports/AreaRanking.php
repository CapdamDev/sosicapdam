<?php

namespace App\Filament\Widgets\Reports;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class AreaRanking extends TableWidget
{
    use ReadsReportFilters;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Áreas que más reportan')
            ->records(fn () => $this->report()->areas())
            ->paginated([10, 25])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('Sin reportes en este periodo')
            ->columns([
                TextColumn::make('area')->label('Departamento')->weight('bold')->description(fn (array $record) => $record['directorate']),
                TextColumn::make('received')->label('Reportes')->numeric(),
                TextColumn::make('open')->label('Abiertos')->numeric(),
            ]);
    }
}
