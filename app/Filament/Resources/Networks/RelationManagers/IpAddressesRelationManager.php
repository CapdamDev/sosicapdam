<?php

namespace App\Filament\Resources\Networks\RelationManagers;

use App\Filament\Resources\IpAddresses\Schemas\IpAddressForm;
use App\Filament\Resources\IpAddresses\Tables\IpAddressesTable;
use App\Models\Network;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class IpAddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'ipAddresses';

    protected static ?string $title = 'Direcciones IP';

    protected static ?string $modelLabel = 'dirección IP';

    protected static ?string $pluralModelLabel = 'direcciones IP';

    /** Assigning and releasing IPs is the main job of the network view page. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return IpAddressForm::configure($schema, withNetworkSelect: false, network: fn () => $this->getOwnerRecord());
    }

    public function table(Table $table): Table
    {
        /** @var Network $network */
        $network = $this->getOwnerRecord();

        return IpAddressesTable::configure($table, showNetwork: false)
            ->recordTitleAttribute('address')
            ->headerActions([
                CreateAction::make()
                    ->label('Registrar IP')
                    ->fillForm(fn () => ['address' => $network->nextAvailableAddress()]),
            ]);
    }
}
