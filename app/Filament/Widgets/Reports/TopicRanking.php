<?php

namespace App\Filament\Widgets\Reports;

use App\Support\Reports\Duration;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TopicRanking extends TableWidget
{
    use ReadsReportFilters;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Temas más reportados')
            ->records(fn () => $this->report()->topics())
            ->paginated([10, 25])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('Sin reportes en este periodo')
            ->columns([
                TextColumn::make('topic')->label('Tema')->weight('bold')->description(fn (array $record) => $record['category']),
                TextColumn::make('received')->label('Reportes')->numeric(),
                TextColumn::make('share')->label('%')->suffix(' %'),
                TextColumn::make('resolution_avg')->label('Solución prom.')->formatStateUsing(fn ($state) => Duration::human($state))->placeholder('-'),
            ]);
    }
}
