<?php

namespace App\Filament\Resources\MailAccounts\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MailAccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Cuenta')
                    ->columnSpan(2)
                    ->columns(2)
                    ->components([
                        TextInput::make('address')
                            ->label('Correo')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->placeholder('auxiliarcompras@capdam.gob.mx'),
                        TextInput::make('display_name')
                            ->label('Nombre de la cuenta')
                            ->placeholder('Auxiliar de Compras')
                            ->maxLength(255),
                        Select::make('department_id')
                            ->label('Departamento')
                            ->relationship('department', 'name')
                            ->searchable()
                            ->preload(),
                        TextInput::make('provider')
                            ->label('Proveedor')
                            ->default('Hostinger')
                            ->required()
                            ->maxLength(50),
                        Toggle::make('is_active')
                            ->label('Activa')
                            ->default(true),
                        Textarea::make('notes')->label('Notas')->rows(2)->columnSpanFull(),
                    ]),
                Section::make('Uso del buzón')
                    ->description('Cópialo de la barra de Hostinger.')
                    ->columnSpan(1)
                    ->components([
                        SizeInput::make('quota_mb', 'Capacidad'),
                        SizeInput::make('used_mb', 'Usado'),
                    ]),
                Section::make('Usuarios de la cuenta')
                    ->description('Personas que usan este correo. Una cuenta compartida tiene varias.')
                    ->columnSpanFull()
                    ->components([
                        Repeater::make('holders')
                            ->hiddenLabel()
                            ->relationship()
                            ->columns(3)
                            ->defaultItems(1)
                            ->addActionLabel('Agregar persona')
                            ->itemLabel(fn (array $state) => $state['name'] ?? null)
                            ->schema([
                                TextInput::make('name')->label('Nombre completo')->required()->maxLength(255),
                                TextInput::make('position')->label('Puesto')->maxLength(255),
                                Select::make('department_id')
                                    ->label('Departamento')
                                    ->relationship('department', 'name')
                                    ->searchable()
                                    ->preload(),
                            ]),
                    ]),
            ]);
    }
}
