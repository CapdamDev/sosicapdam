<?php

namespace App\Filament\Resources\IpAddresses;

use App\Filament\Resources\IpAddresses\Pages\CreateIpAddress;
use App\Filament\Resources\IpAddresses\Pages\EditIpAddress;
use App\Filament\Resources\IpAddresses\Pages\ListIpAddresses;
use App\Filament\Resources\IpAddresses\Schemas\IpAddressForm;
use App\Filament\Resources\IpAddresses\Tables\IpAddressesTable;
use App\Models\IpAddress;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class IpAddressResource extends Resource
{
    protected static ?string $model = IpAddress::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static string|UnitEnum|null $navigationGroup = 'Red';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'dirección IP';

    protected static ?string $pluralModelLabel = 'direcciones IP';

    protected static ?string $slug = 'ips';

    protected static ?string $recordTitleAttribute = 'address';

    public static function form(Schema $schema): Schema
    {
        return IpAddressForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return IpAddressesTable::configure($table);
    }

    /** @return list<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['address', 'hostname'];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIpAddresses::route('/'),
            'create' => CreateIpAddress::route('/create'),
            'edit' => EditIpAddress::route('/{record}/edit'),
        ];
    }
}
