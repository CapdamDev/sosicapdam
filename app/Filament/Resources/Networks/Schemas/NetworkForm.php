<?php

namespace App\Filament\Resources\Networks\Schemas;

use App\Models\Network;
use App\Support\Network\Subnet;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class NetworkForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Segmento')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->placeholder('Oficinas centrales')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('network_address')
                            ->label('Dirección de red')
                            ->placeholder('192.168.1.0')
                            // Prefilled when coming from the network calculator.
                            ->default(fn () => request()->query('network_address'))
                            ->disabled(fn (?Network $record) => $record?->ipAddresses()->exists() ?? false)
                            ->helperText(fn (?Network $record) => $record?->ipAddresses()->exists()
                                ? 'No se puede cambiar: la red ya tiene IPs registradas.'
                                : 'Si escribes una IP de host se ajusta a la dirección de red.')
                            ->required()
                            ->ipv4()
                            ->live(onBlur: true)
                            ->rules([self::noOverlapRule()]),
                        Select::make('prefix')
                            ->label('Máscara')
                            ->options(self::prefixOptions())
                            ->default(fn () => (int) request()->query('prefix', 24))
                            ->required()
                            ->disabled(fn (?Network $record) => $record?->ipAddresses()->exists() ?? false)
                            ->live(),
                        TextInput::make('gateway')
                            ->label('Puerta de enlace')
                            ->placeholder('192.168.1.1')
                            ->ipv4()
                            ->rules([self::insideNetworkRule()]),
                        TextInput::make('vlan_id')
                            ->label('VLAN')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(4094),
                        TextInput::make('dns_primary')
                            ->label('DNS primario')
                            ->ipv4(),
                        TextInput::make('dns_secondary')
                            ->label('DNS secundario')
                            ->ipv4(),
                    ]),
                Section::make('Cálculo del segmento')
                    ->description('Se actualiza al escribir la dirección y la máscara.')
                    ->columns(2)
                    ->components([
                        TextEntry::make('calc_range')
                            ->label('Rango utilizable')
                            ->state(fn (Get $get) => self::calc($get, fn (Subnet $s) => "{$s->firstHost()} – {$s->lastHost()}")),
                        TextEntry::make('calc_broadcast')
                            ->label('Broadcast')
                            ->state(fn (Get $get) => self::calc($get, fn (Subnet $s) => $s->broadcast())),
                        TextEntry::make('calc_mask')
                            ->label('Máscara / wildcard')
                            ->state(fn (Get $get) => self::calc($get, fn (Subnet $s) => "{$s->mask()} / {$s->wildcard()}")),
                        TextEntry::make('calc_hosts')
                            ->label('Hosts utilizables')
                            ->state(fn (Get $get) => self::calc($get, fn (Subnet $s) => number_format($s->usableHosts()))),
                    ]),
                TextInput::make('location')
                    ->label('Ubicación / sitio')
                    ->maxLength(255),
                Textarea::make('description')
                    ->label('Descripción')
                    ->rows(2),
            ]);
    }

    /** @return array<int, string> */
    public static function prefixOptions(int $from = 8, int $to = 32): array
    {
        $options = [];

        for ($prefix = $from; $prefix <= $to; $prefix++) {
            $subnet = new Subnet('0.0.0.0', $prefix);
            $options[$prefix] = sprintf('/%d — %s (%s hosts)', $prefix, $subnet->mask(), number_format($subnet->usableHosts()));
        }

        return $options;
    }

    private static function subnetFrom(Get $get): ?Subnet
    {
        $address = $get('network_address');
        $prefix = $get('prefix');

        if (! is_string($address) || ! Subnet::isValidAddress($address) || blank($prefix)) {
            return null;
        }

        return new Subnet($address, (int) $prefix);
    }

    private static function calc(Get $get, Closure $format): string
    {
        $subnet = self::subnetFrom($get);

        return $subnet ? $format($subnet) : '—';
    }

    private static function noOverlapRule(): Closure
    {
        return fn (Get $get, ?Network $record) => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
            $subnet = self::subnetFrom($get);

            if ($subnet === null) {
                return;
            }

            $clash = Network::query()
                ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                ->get()
                ->first(fn (Network $other) => $other->subnet()->overlaps($subnet));

            if ($clash) {
                $fail("El segmento {$subnet->cidr()} se traslapa con la red \"{$clash->name}\" ({$clash->cidr}).");
            }
        };
    }

    private static function insideNetworkRule(): Closure
    {
        return fn (Get $get) => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
            $subnet = self::subnetFrom($get);

            if ($subnet !== null && filled($value) && ! $subnet->isUsableHost($value)) {
                $fail("La puerta de enlace debe estar dentro del rango {$subnet->firstHost()} – {$subnet->lastHost()}.");
            }
        };
    }
}
