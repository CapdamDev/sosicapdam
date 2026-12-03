<?php

namespace App\Filament\Resources\IpAddresses;

use App\Enums\IpStatus;
use App\Models\Equipment;
use App\Models\IpAddress;
use App\Support\Network\Pinger;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;

/** Row actions shared by the IP address resource and the network relation manager. */
class IpAddressActions
{
    public const MAX_BULK_PING = 256;

    public static function assign(): Action
    {
        return Action::make('assign')
            ->label('Asignar')
            ->icon('heroicon-o-link')
            ->color('primary')
            ->visible(fn (IpAddress $record) => $record->status === IpStatus::Available)
            ->authorize(fn (IpAddress $record) => auth()->user()->can('update', $record))
            ->modalHeading(fn (IpAddress $record) => "Asignar {$record->address}")
            ->schema([
                Select::make('equipment_id')
                    ->label('Equipo')
                    ->options(fn () => Equipment::query()
                        ->orderBy('inventory_number')
                        ->get()
                        ->mapWithKeys(fn (Equipment $e) => [$e->id => trim("{$e->inventory_number} · {$e->hostname} · {$e->assigned_to}", ' ·')]))
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn ($state, callable $set) => $set('hostname', Equipment::find($state)?->hostname))
                    ->helperText('Déjalo vacío para asignar a un dispositivo no inventariado.'),
                TextInput::make('hostname')
                    ->label('Hostname')
                    ->required(fn (callable $get) => blank($get('equipment_id'))),
                TextInput::make('description')
                    ->label('Descripción'),
            ])
            ->action(function (IpAddress $record, array $data): void {
                $record->update([...$data, 'status' => IpStatus::Assigned]);

                Notification::make()->success()->title("{$record->address} asignada")->send();
            });
    }

    public static function release(): Action
    {
        return Action::make('release')
            ->label('Liberar')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription('La IP volverá a quedar disponible y se quitará el equipo asociado.')
            ->visible(fn (IpAddress $record) => $record->status !== IpStatus::Available)
            ->authorize(fn (IpAddress $record) => auth()->user()->can('update', $record))
            ->action(function (IpAddress $record): void {
                $record->release();

                Notification::make()->success()->title("{$record->address} liberada")->send();
            });
    }

    public static function ping(): Action
    {
        return Action::make('ping')
            ->label('Ping')
            ->icon('heroicon-o-signal')
            ->color('info')
            ->authorize(fn () => auth()->user()->can('ip_addresses.ping'))
            ->action(function (IpAddress $record, Pinger $pinger): void {
                $alive = $pinger->isAlive($record->address);
                self::storePingResult($record, $alive);

                $alive
                    ? Notification::make()->success()->title("{$record->address} responde")->send()
                    : Notification::make()->warning()->title("{$record->address} no responde")
                        ->body($record->status === IpStatus::Available
                            ? 'Probablemente está libre (o el equipo bloquea ICMP).'
                            : 'El equipo asignado puede estar apagado o bloquear ICMP.')
                        ->send();
            });
    }

    public static function pingBulk(): BulkAction
    {
        return BulkAction::make('ping')
            ->label('Verificar con ping')
            ->icon('heroicon-o-signal')
            ->authorize(fn () => auth()->user()->can('ip_addresses.ping'))
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, Pinger $pinger): void {
                $records = $records->take(self::MAX_BULK_PING);
                $results = $pinger->pingMany($records->pluck('address'));

                $records->each(fn (IpAddress $ip) => self::storePingResult($ip, $results[$ip->address]));
                $alive = count(array_filter($results));
                $conflicts = $records->filter(fn (IpAddress $ip) => $results[$ip->address] && $ip->status === IpStatus::Available);

                Notification::make()
                    ->title("{$alive} de {$records->count()} IPs responden")
                    ->body($conflicts->isEmpty() ? null : 'Responden pero figuran como disponibles: '.$conflicts->pluck('address')->implode(', '))
                    ->color($conflicts->isEmpty() ? 'success' : 'warning')
                    ->persistent($conflicts->isNotEmpty())
                    ->send();
            });
    }

    private static function storePingResult(IpAddress $ip, bool $alive): void
    {
        $ip->forceFill([
            'last_ping_ok' => $alive,
            'last_seen_at' => $alive ? now() : $ip->last_seen_at,
        ])->saveQuietly();
    }
}
