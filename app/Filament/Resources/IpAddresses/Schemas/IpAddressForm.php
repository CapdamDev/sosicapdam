<?php

namespace App\Filament\Resources\IpAddresses\Schemas;

use App\Enums\IpStatus;
use App\Models\Network;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class IpAddressForm
{
    /**
     * @param  bool  $withNetworkSelect  false inside the network relation manager,
     *                                   where the network is implied by the owner record.
     */
    public static function configure(Schema $schema, bool $withNetworkSelect = true, ?Closure $network = null): Schema
    {
        $network ??= fn (Get $get) => Network::find($get('network_id'));

        return $schema
            ->columns(2)
            ->components([
                Select::make('network_id')
                    ->label('Red')
                    ->relationship('network', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Network $record) => "{$record->name} ({$record->cidr})")
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set) use ($network): void {
                        if (blank($get('address'))) {
                            $set('address', $network($get)?->nextAvailableAddress());
                        }
                    })
                    ->visible($withNetworkSelect),
                TextInput::make('address')
                    ->label('Dirección IP')
                    ->required()
                    ->ipv4()
                    ->unique(ignoreRecord: true)
                    ->rules([
                        fn (Get $get) => function (string $attribute, mixed $value, Closure $fail) use ($get, $network): void {
                            $owner = $network($get);

                            if ($owner && filled($value) && ! $owner->subnet()->isUsableHost($value)) {
                                $fail("La IP no pertenece al rango de {$owner->name} ({$owner->subnet()->firstHost()} – {$owner->subnet()->lastHost()}).");
                            }
                        },
                    ]),
                Select::make('status')
                    ->label('Estado')
                    ->options(IpStatus::class)
                    ->default(IpStatus::Available)
                    ->helperText('Si eliges un equipo, el estado pasa a "Asignada".')
                    ->required(),
                Select::make('equipment_id')
                    ->label('Equipo')
                    ->relationship('equipment', 'inventory_number')
                    ->getOptionLabelFromRecordUsing(fn ($record) => trim("{$record->inventory_number} · {$record->hostname}", ' ·'))
                    ->searchable(['inventory_number', 'hostname', 'assigned_to'])
                    ->preload(),
                TextInput::make('hostname')
                    ->label('Hostname')
                    ->maxLength(255),
                TextInput::make('description')
                    ->label('Descripción')
                    ->maxLength(255),
            ]);
    }
}
