<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nombre')->weight('bold')->searchable(['name', 'last_name'])->sortable()
                    ->formatStateUsing(fn (User $record) => $record->full_name),
                TextColumn::make('username')->label('Usuario')->searchable()->sortable()->copyable(),
                TextColumn::make('email')->label('Correo')->searchable()->placeholder('-')->toggleable(),
                TextColumn::make('roles.name')->label('Roles')->badge()->placeholder('Sin acceso'),
                TextColumn::make('created_at')->label('Alta')->date('d/m/Y')->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('roles')->label('Rol')->relationship('roles', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
