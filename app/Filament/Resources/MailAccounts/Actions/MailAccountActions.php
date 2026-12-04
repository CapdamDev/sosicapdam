<?php

namespace App\Filament\Resources\MailAccounts\Actions;

use App\Filament\Resources\MailAccounts\Schemas\SizeInput;
use App\Models\MailAccount;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

/** Row/page actions shared by the list and the view page. */
class MailAccountActions
{
    /** Type the current usage from Hostinger's bar. */
    public static function updateUsage(): Action
    {
        return Action::make('updateUsage')
            ->label('Actualizar uso')
            ->icon('heroicon-o-arrow-path')
            ->color('gray')
            ->authorize(fn (MailAccount $record) => auth()->user()->can('update', $record))
            ->modalHeading(fn (MailAccount $record) => "Uso de {$record->address}")
            ->modalDescription('Copia los valores de la barra de uso en Hostinger.')
            ->modalWidth('md')
            ->fillForm(fn (MailAccount $record) => ['used_mb' => $record->used_mb, 'quota_mb' => $record->quota_mb])
            ->schema([
                SizeInput::make('used_mb', 'Usado')->required(),
                SizeInput::make('quota_mb', 'Capacidad')->required()->gt(0),
            ])
            ->action(function (MailAccount $record, array $data): void {
                $record->update([...$data, 'usage_checked_at' => now()]);

                Notification::make()->success()
                    ->title("{$record->address}: {$record->usagePercent()} %")
                    ->body($record->usageLabel())
                    ->send();
            });
    }

    /** Log a manual backup that emptied (part of) the mailbox. */
    public static function logBackup(): Action
    {
        return Action::make('logBackup')
            ->label('Registrar respaldo')
            ->icon('heroicon-o-archive-box-arrow-down')
            ->color(fn (MailAccount $record) => $record->usagePercent() >= MailAccount::WARNING_PERCENT ? 'warning' : 'gray')
            ->authorize(fn (MailAccount $record) => auth()->user()->can('update', $record))
            ->modalHeading(fn (MailAccount $record) => "Respaldo de {$record->address}")
            ->modalDescription('Registra el respaldo manual que hiciste para vaciar el buzón. El uso de la cuenta se actualiza con el valor "Después".')
            ->fillForm(fn (MailAccount $record) => ['performed_at' => now(), 'used_before_mb' => $record->used_mb])
            ->schema([
                DateTimePicker::make('performed_at')->label('Fecha del respaldo')->required()->seconds(false)->maxDate(now()->addDay()),
                SizeInput::make('used_before_mb', 'Usado antes'),
                SizeInput::make('used_after_mb', 'Usado después')->required()->helperText('Lo que marca Hostinger al terminar.'),
                TextInput::make('location')->label('Dónde quedó el respaldo')->placeholder('NAS \\\\respaldos\\\\correo\\\\2026-12')->maxLength(255),
                Textarea::make('notes')->label('Notas')->rows(2),
            ])
            ->action(function (MailAccount $record, array $data): void {
                $record->backups()->create([...$data, 'user_id' => auth()->id()]);
                $record->refresh();

                Notification::make()->success()
                    ->title('Respaldo registrado')
                    ->body("{$record->address} quedó en {$record->usagePercent()} % ({$record->usageLabel()}).")
                    ->send();
            });
    }
}
