<?php

namespace App\Filament\Resources\MailAccounts\RelationManagers;

use App\Models\MailAccount;
use App\Models\MailAccountBackup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** History of manual backups (logged with the "Registrar respaldo" action). */
class BackupsRelationManager extends RelationManager
{
    protected static string $relationship = 'backups';

    protected static ?string $title = 'Respaldos';

    protected static ?string $modelLabel = 'respaldo';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->defaultSort('performed_at', 'desc')
            ->emptyStateHeading('Sin respaldos registrados')
            ->columns([
                TextColumn::make('performed_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('used_before_mb')->label('Antes')->formatStateUsing(fn (?int $state) => MailAccount::formatSize($state))->placeholder('-'),
                TextColumn::make('used_after_mb')->label('Después')->formatStateUsing(fn (?int $state) => MailAccount::formatSize($state))->placeholder('-'),
                TextColumn::make('freed')->label('Liberado')->state(fn (MailAccountBackup $record) => $record->freedMb())
                    ->formatStateUsing(fn (?int $state) => MailAccount::formatSize($state))->placeholder('-')->color('success'),
                TextColumn::make('location')->label('Ubicación')->placeholder('-')->copyable()->wrap(),
                TextColumn::make('user.name')->label('Hizo')->placeholder('-'),
                TextColumn::make('notes')->label('Notas')->placeholder('-')->limit(50)->toggleable(),
            ]);
    }
}
