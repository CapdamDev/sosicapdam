<?php

namespace App\Filament\Widgets\Reports;

use App\Support\Reports\Duration;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TechnicianRanking extends TableWidget
{
    use ReadsReportFilters;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Ranking de técnicos')
            ->description('Ordenado por tickets resueltos en el periodo; empate: menor tiempo de solución.')
            ->records(fn () => $this->report()->technicians())
            ->paginated(false)
            ->emptyStateHeading('Nadie resolvió tickets en este periodo')
            ->columns([
                TextColumn::make('rank')->label('#')->badge()
                    ->color(fn (int $state) => match ($state) {
                        1 => 'warning', 2 => 'gray', 3 => 'danger', default => 'gray'
                    }),
                TextColumn::make('name')->label('Técnico')->weight('bold'),
                TextColumn::make('resolved')->label('Resueltos')->numeric(),
                TextColumn::make('resolution_avg')->label('Solución promedio')->formatStateUsing(fn ($state) => Duration::human($state))->placeholder('-'),
                TextColumn::make('resolution_median')->label('Mediana')->formatStateUsing(fn ($state) => Duration::human($state))->placeholder('-'),
                TextColumn::make('attention_avg')->label('Atención promedio')->formatStateUsing(fn ($state) => Duration::human($state))->placeholder('-'),
                TextColumn::make('wait_avg')->label('Espera de sus tickets')->formatStateUsing(fn ($state) => Duration::human($state))->placeholder('-'),
                TextColumn::make('compliance')->label('Cumplimiento')->suffix(' %')->placeholder('-')->badge()
                    ->color(fn (?float $state) => match (true) {
                        $state === null => 'gray', $state >= 90 => 'success', $state >= 70 => 'warning', default => 'danger'
                    }),
                TextColumn::make('open')->label('Abiertos ahora')->numeric()->color(fn (int $state) => $state > 0 ? 'warning' : 'gray'),
            ]);
    }
}
