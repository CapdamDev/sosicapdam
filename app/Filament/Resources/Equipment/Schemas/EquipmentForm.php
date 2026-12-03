<?php

namespace App\Filament\Resources\Equipment\Schemas;

use App\Enums\EquipmentStatus;
use App\Enums\EquipmentType;
use App\Models\Equipment;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EquipmentForm
{
    public const MAC_REGEX = '/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Identificación')
                    ->columns(2)
                    ->components([
                        TextInput::make('inventory_number')
                            ->label('No. de inventario')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('serial_number')
                            ->label('No. de serie')
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Select::make('type')
                            ->label('Tipo')
                            ->options(EquipmentType::class)
                            ->default(EquipmentType::Desktop)
                            ->required(),
                        Select::make('status')
                            ->label('Estado')
                            ->options(EquipmentStatus::class)
                            ->default(EquipmentStatus::Active)
                            ->required(),
                        TextInput::make('brand')
                            ->label('Marca')
                            ->maxLength(255),
                        TextInput::make('model')
                            ->label('Modelo')
                            ->maxLength(255),
                    ]),
                Section::make('Ubicación y resguardo')
                    ->columns(2)
                    ->components([
                        Select::make('department_id')
                            ->label('Departamento')
                            ->relationship('department', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')->label('Nombre')->required()->unique('departments', 'name'),
                                TextInput::make('location')->label('Ubicación'),
                            ]),
                        TextInput::make('site')
                            ->label('Sede')
                            ->datalist(fn () => Equipment::query()->whereNotNull('site')->distinct()->orderBy('site')->pluck('site')->all())
                            ->maxLength(255),
                        TextInput::make('assigned_to')
                            ->label('Responsable / usuario')
                            ->maxLength(255),
                        DatePicker::make('purchase_date')
                            ->label('Fecha de compra'),
                        DatePicker::make('warranty_expires_at')
                            ->label('Garantía hasta')
                            ->afterOrEqual('purchase_date'),
                    ]),
                Section::make('Especificaciones')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('processor')
                            ->label('Procesador')
                            ->maxLength(255),
                        TextInput::make('ram_gb')
                            ->label('RAM')
                            ->suffix('GB')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(4096),
                        TextInput::make('storage')
                            ->label('Almacenamiento')
                            ->placeholder('SSD 512 GB')
                            ->maxLength(255),
                        TextInput::make('operating_system')
                            ->label('Sistema operativo')
                            ->maxLength(255),
                        TextInput::make('hostname')
                            ->label('Nombre de equipo (hostname)')
                            ->maxLength(255),
                        TextInput::make('mac_address')
                            ->label('Dirección MAC')
                            ->placeholder('AA:BB:CC:DD:EE:FF')
                            ->regex(self::MAC_REGEX)
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state) => $state ? strtoupper(str_replace('-', ':', $state)) : null),
                    ]),
                Textarea::make('notes')
                    ->label('Notas')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
