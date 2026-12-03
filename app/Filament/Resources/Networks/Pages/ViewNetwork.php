<?php

namespace App\Filament\Resources\Networks\Pages;

use App\Filament\Resources\Networks\NetworkResource;
use App\Models\Network;
use App\Support\Network\NetworkScanner;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use InvalidArgumentException;

/** @property Network $record */
class ViewNetwork extends ViewRecord
{
    protected static string $resource = NetworkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')
                ->label('Generar IPs del rango')
                ->icon('heroicon-o-queue-list')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription(fn () => "Se crearán como \"Disponible\" las IPs de {$this->record->subnet()->firstHost()} a {$this->record->subnet()->lastHost()} que aún no estén registradas. La puerta de enlace queda reservada.")
                ->authorize(fn () => auth()->user()->can('update', $this->record))
                ->action(function (): void {
                    try {
                        $created = $this->record->generateAddresses();
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title("{$created} IPs agregadas")->send();
                }),
            Action::make('scan')
                ->label('Escanear red (ping)')
                ->icon('heroicon-o-signal')
                ->color('info')
                ->requiresConfirmation()
                ->modalDescription('Hace ping a todas las IPs utilizables desde el servidor. Puede tardar unos segundos. Los equipos con firewall que bloquea ICMP aparecerán como "no responde".')
                ->authorize(fn () => auth()->user()->can('ip_addresses.ping'))
                ->action(function (NetworkScanner $scanner): void {
                    try {
                        $result = $scanner->scan($this->record);
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    $lines = [];
                    if ($result['undocumented']) {
                        $lines[] = '<strong>Responden pero no están documentadas (posible conflicto):</strong> '.implode(', ', $result['undocumented']);
                    }
                    if ($result['silent_assigned']) {
                        $lines[] = '<strong>Asignadas que no responden:</strong> '.implode(', ', $result['silent_assigned']);
                    }

                    Notification::make()
                        ->title(count($result['alive'])." de {$result['scanned']} hosts responden")
                        ->body($lines ? implode('<br>', $lines) : 'Todo coincide con lo documentado.')
                        ->color($result['undocumented'] ? 'warning' : 'success')
                        ->persistent()
                        ->send();
                }),
            EditAction::make(),
        ];
    }
}
