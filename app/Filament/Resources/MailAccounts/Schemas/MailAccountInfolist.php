<?php

namespace App\Filament\Resources\MailAccounts\Schemas;

use App\Models\MailAccount;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MailAccountInfolist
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
                        TextEntry::make('address')->label('Correo')->weight('bold')->copyable(),
                        TextEntry::make('display_name')->label('Nombre de la cuenta')->placeholder('-'),
                        TextEntry::make('department.name')->label('Departamento')->placeholder('-'),
                        TextEntry::make('provider')->label('Proveedor'),
                        TextEntry::make('is_active')->label('Estado')->badge()
                            ->formatStateUsing(fn (bool $state) => $state ? 'Activa' : 'Inactiva')
                            ->color(fn (bool $state) => $state ? 'success' : 'gray'),
                        TextEntry::make('notes')->label('Notas')->placeholder('-')->columnSpanFull(),
                    ]),
                Section::make('Uso del buzón')
                    ->columnSpan(1)
                    ->components([
                        TextEntry::make('usage')
                            ->hiddenLabel()
                            ->state(fn (MailAccount $record) => $record->usagePercent() === null ? 'Sin dato' : $record->usagePercent().' % lleno')
                            ->badge()
                            ->size('lg')
                            ->color(fn (MailAccount $record) => $record->usageColor()),
                        TextEntry::make('usage_label')->label('Usado')->state(fn (MailAccount $record) => $record->usageLabel())->placeholder('-'),
                        TextEntry::make('usage_checked_at')->label('Revisado')->since()->dateTimeTooltip('d/m/Y H:i')->placeholder('Nunca'),
                        TextEntry::make('last_backup_at')->label('Último respaldo')->since()->dateTimeTooltip('d/m/Y H:i')->placeholder('Nunca'),
                    ]),
                Section::make('Usuarios de la cuenta')
                    ->columnSpanFull()
                    ->components([
                        RepeatableEntry::make('holders')
                            ->hiddenLabel()
                            ->placeholder('Nadie asignado')
                            ->table([
                                TableColumn::make('Nombre'),
                                TableColumn::make('Puesto'),
                                TableColumn::make('Departamento'),
                            ])
                            ->schema([
                                TextEntry::make('name'),
                                TextEntry::make('position')->placeholder('-'),
                                TextEntry::make('department.name')->placeholder('-'),
                            ]),
                    ]),
            ]);
    }
}
