<?php

namespace App\Filament\Resources\Departments;

use App\Filament\Resources\Departments\Pages\ManageDepartments;
use App\Models\Department;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class DepartmentResource extends Resource
{
    protected static ?string $model = Department::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Organización';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'departamento';

    protected static ?string $pluralModelLabel = 'departamentos';

    protected static ?string $slug = 'departamentos';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('directorate_id')
                    ->label('Dirección')
                    ->relationship('directorate', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->createOptionForm([
                        TextInput::make('name')->label('Nombre')->required()->unique('directorates', 'name'),
                    ]),
                TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                TextInput::make('location')
                    ->label('Ubicación')
                    ->maxLength(255),
                TextInput::make('manager')
                    ->label('Jefe de área')
                    ->maxLength(255),
                TextInput::make('phone_extension')
                    ->label('Extensión')
                    ->maxLength(20),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('directorate')->withCount('equipment'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nombre')->weight('bold')->searchable()->sortable(),
                TextColumn::make('directorate.name')->label('Dirección')->placeholder('Sin dirección')->sortable()->searchable(),
                TextColumn::make('location')->label('Ubicación')->placeholder('-')->searchable(),
                TextColumn::make('manager')->label('Jefe de área')->placeholder('-')->searchable(),
                TextColumn::make('phone_extension')->label('Extensión')->placeholder('-'),
                TextColumn::make('equipment_count')->label('Equipos')->badge()->sortable(),
            ])
            ->filters([
                SelectFilter::make('directorate_id')->label('Dirección')->relationship('directorate', 'name')->preload(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDepartments::route('/'),
        ];
    }
}
