<?php

namespace App\Filament\Resources\Networks;

use App\Filament\Resources\Networks\Pages\CreateNetwork;
use App\Filament\Resources\Networks\Pages\EditNetwork;
use App\Filament\Resources\Networks\Pages\ListNetworks;
use App\Filament\Resources\Networks\Pages\ViewNetwork;
use App\Filament\Resources\Networks\RelationManagers\IpAddressesRelationManager;
use App\Filament\Resources\Networks\Schemas\NetworkForm;
use App\Filament\Resources\Networks\Schemas\NetworkInfolist;
use App\Filament\Resources\Networks\Tables\NetworksTable;
use App\Models\Network;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class NetworkResource extends Resource
{
    protected static ?string $model = Network::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = 'Red';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'red';

    protected static ?string $pluralModelLabel = 'redes';

    protected static ?string $slug = 'redes';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return NetworkForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return NetworkInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NetworksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            IpAddressesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNetworks::route('/'),
            'create' => CreateNetwork::route('/create'),
            'view' => ViewNetwork::route('/{record}'),
            'edit' => EditNetwork::route('/{record}/edit'),
        ];
    }
}
