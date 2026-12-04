<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\MailAccounts\Actions\MailAccountActions;
use App\Filament\Resources\MailAccounts\MailAccountResource;
use App\Models\MailAccount;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Mailboxes at WARNING_PERCENT or more, fullest first. Hidden when there are none. */
class MailboxesToBackUp extends TableWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (auth()->user()?->can('mail_accounts.view') ?? false)
            && MailAccount::query()->where('is_active', true)->atLeastFull(MailAccount::WARNING_PERCENT)->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Buzones de correo por respaldar')
            ->description('Al '.MailAccount::WARNING_PERCENT.' % o más según el último dato capturado de Hostinger.')
            ->query(fn () => MailAccount::query()
                ->with('holders')
                ->where('is_active', true)
                ->atLeastFull(MailAccount::WARNING_PERCENT)
                ->orderByRaw(MailAccount::USAGE_SQL.' DESC'))
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->recordUrl(fn (MailAccount $record) => MailAccountResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('address')->label('Correo')->weight('bold')
                    ->description(fn (MailAccount $record) => $record->holders->pluck('name')->implode(', ')),
                TextColumn::make('usage')->label('Lleno')
                    ->state(fn (MailAccount $record) => $record->usagePercent().' %')
                    ->badge()
                    ->color(fn (MailAccount $record) => $record->usageColor())
                    ->description(fn (MailAccount $record) => $record->usageLabel()),
                TextColumn::make('usage_checked_at')->label('Revisado')->since()->placeholder('Nunca'),
                TextColumn::make('last_backup_at')->label('Último respaldo')->since()->placeholder('Nunca'),
            ])
            ->recordActions([
                MailAccountActions::updateUsage(),
                MailAccountActions::logBackup(),
            ]);
    }
}
