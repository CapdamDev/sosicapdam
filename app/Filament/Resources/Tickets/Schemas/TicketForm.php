<?php

namespace App\Filament\Resources\Tickets\Schemas;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Filament\Schemas\OrganizationFields;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/** Staff form: used to edit reports and to register ones received by phone. */
class TicketForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Reporte')
                    ->columnSpan(2)
                    ->columns(2)
                    ->components([
                        ToggleButtons::make('category')
                            ->label('Tipo')
                            ->options(TicketCategory::class)
                            ->inline()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('topic', null))
                            ->dehydrated(false)
                            ->afterStateHydrated(fn (ToggleButtons $component, $record) => $component->state($record?->category))
                            ->columnSpanFull(),
                        Select::make('topic')
                            ->label('Tema')
                            ->options(fn (Get $get) => self::category($get)?->topicOptions() ?? [])
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('requester_first_name')->label('Nombre')->required()->maxLength(100),
                        TextInput::make('requester_last_name')->label('Apellidos')->maxLength(150),
                        TextInput::make('requester_phone')->label('Extensión o teléfono')->maxLength(50),
                        TextInput::make('equipment_reference')->label('Equipo / PC (como lo reportó)')->required()->maxLength(150),
                        ...OrganizationFields::make(),
                        Textarea::make('description')->label('Descripción')->required()->rows(5)->columnSpanFull(),
                    ]),
                Section::make('Atención')
                    ->columnSpan(1)
                    ->components([
                        ToggleButtons::make('priority')
                            ->label('Urgencia')
                            ->options(TicketPriority::class),
                        Select::make('status')
                            ->label('Estado')
                            ->options(TicketStatus::class)
                            ->default(TicketStatus::New)
                            ->required(),
                        Select::make('assigned_to')
                            ->label('Técnico asignado')
                            ->options(fn () => User::permission('tickets.update')->orderBy('name')->pluck('name', 'id'))
                            ->searchable(),
                        Select::make('equipment_id')
                            ->label('Equipo del inventario')
                            ->relationship('equipment', 'inventory_number')
                            ->getOptionLabelFromRecordUsing(fn ($record) => trim("{$record->inventory_number} · {$record->hostname} · {$record->assigned_to}", ' ·'))
                            ->searchable(['inventory_number', 'hostname', 'serial_number', 'assigned_to'])
                            ->helperText('Se enlaza solo si el nombre reportado coincide con un hostname, inventario o serie.'),
                        Select::make('requester_user_id')
                            ->label('Cuenta del reportante')
                            ->relationship('requester', 'username', fn ($query) => $query->whereDoesntHave('roles'))
                            ->getOptionLabelFromRecordUsing(fn (User $record) => "{$record->full_name} · {$record->username}")
                            ->searchable(['name', 'last_name', 'username', 'email'])
                            ->helperText('Liga el ticket a la cuenta del usuario: lo verá en "Mis tickets" y recibirá avisos.')
                            ->hiddenOn('create'),
                        Textarea::make('resolution')
                            ->label('Solución')
                            ->rows(4)
                            ->required(fn (Get $get) => in_array($get('status'), [TicketStatus::Resolved, TicketStatus::Closed, 'resolved', 'closed'], true)),
                    ]),
            ]);
    }

    private static function category(Get $get): ?TicketCategory
    {
        $state = $get('category');

        return $state instanceof TicketCategory ? $state : TicketCategory::tryFrom((string) $state);
    }
}
