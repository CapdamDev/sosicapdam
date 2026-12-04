<?php

namespace App\Filament\Resources\MailAccounts\Tables;

use App\Filament\Resources\MailAccounts\Actions\MailAccountActions;
use App\Models\MailAccount;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MailAccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['holders', 'department'])->withCount('holders'))
            ->defaultSort(fn (Builder $query) => $query->orderByRaw('('.MailAccount::USAGE_SQL.') IS NULL')->orderByRaw(MailAccount::USAGE_SQL.' DESC'))
            ->columns([
                TextColumn::make('address')
                    ->label('Correo')
                    ->weight('bold')
                    ->copyable()
                    ->description(fn (MailAccount $record) => $record->display_name)
                    ->searchable(['address', 'display_name'])
                    ->sortable(),
                TextColumn::make('holders.name')
                    ->label('Usuarios')
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->placeholder('Sin asignar')
                    ->searchable(),
                TextColumn::make('holders_count')
                    ->label('Personas')
                    ->badge()
                    ->color(fn (int $state) => $state > 1 ? 'info' : 'gray')
                    ->formatStateUsing(fn (int $state) => $state > 1 ? "{$state} (compartida)" : (string) $state)
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('usage')
                    ->label('Buzón lleno')
                    ->state(fn (MailAccount $record) => $record->usagePercent())
                    ->formatStateUsing(fn (?float $state) => $state === null ? null : "{$state} %")
                    ->badge()
                    ->color(fn (MailAccount $record) => $record->usageColor())
                    ->placeholder('Sin dato')
                    ->description(fn (MailAccount $record) => $record->usageLabel())
                    ->sortable(query: fn (Builder $query, string $direction) => $query
                        ->orderByRaw('('.MailAccount::USAGE_SQL.') IS NULL')
                        ->orderByRaw(MailAccount::USAGE_SQL.' '.($direction === 'asc' ? 'ASC' : 'DESC'))),
                TextColumn::make('usage_checked_at')
                    ->label('Revisado')
                    ->since()
                    ->placeholder('Nunca')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('last_backup_at')
                    ->label('Último respaldo')
                    ->since()
                    ->dateTimeTooltip('d/m/Y H:i')
                    ->placeholder('Nunca')
                    ->sortable(),
                TextColumn::make('department.name')->label('Departamento')->placeholder('-')->toggleable(),
                IconColumn::make('is_active')->label('Activa')->boolean()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('fullness')
                    ->label('Buzón')
                    ->options([
                        'danger' => 'Casi lleno (≥ '.MailAccount::DANGER_PERCENT.' %)',
                        'warning' => 'Requiere respaldo (≥ '.MailAccount::WARNING_PERCENT.' %)',
                        'unknown' => 'Sin dato de uso',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'danger' => $query->atLeastFull(MailAccount::DANGER_PERCENT),
                        'warning' => $query->atLeastFull(MailAccount::WARNING_PERCENT),
                        'unknown' => $query->whereRaw('('.MailAccount::USAGE_SQL.') IS NULL'),
                        default => $query,
                    }),
                Filter::make('shared')
                    ->label('Solo compartidas')
                    ->query(fn (Builder $query) => $query->has('holders', '>', 1))
                    ->toggle(),
                SelectFilter::make('department_id')->label('Departamento')->relationship('department', 'name')->preload(),
                TernaryFilter::make('is_active')->label('Activa')->default(true),
            ])
            ->recordActions([
                MailAccountActions::updateUsage(),
                ActionGroup::make([
                    MailAccountActions::logBackup(),
                    ViewAction::make(),
                    EditAction::make(),
                ]),
            ]);
    }
}
