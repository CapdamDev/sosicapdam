<?php

namespace App\Filament\Resources\Directorates;

use App\Filament\Resources\Directorates\Pages\ManageDirectorates;
use App\Models\Directorate;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class DirectorateResource extends Resource
{
    protected static ?string $model = Directorate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Organización';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'dirección';

    protected static ?string $pluralModelLabel = 'direcciones';

    protected static ?string $slug = 'direcciones';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nombre')
                    ->placeholder('Dirección Comercial')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('head')
                    ->label('Titular')
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('departments'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Dirección')->weight('bold')->searchable()->sortable(),
                TextColumn::make('head')->label('Titular')->placeholder('-')->searchable(),
                TextColumn::make('departments_count')->label('Departamentos')->badge()->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('Sus departamentos quedarán sin dirección asignada.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDirectorates::route('/'),
        ];
    }
}
