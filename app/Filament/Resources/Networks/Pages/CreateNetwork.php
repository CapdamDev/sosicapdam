<?php

namespace App\Filament\Resources\Networks\Pages;

use App\Filament\Resources\Networks\NetworkResource;
use App\Models\Network;
use Filament\Resources\Pages\CreateRecord;

/** @property Network $record */
class CreateNetwork extends CreateRecord
{
    protected static string $resource = NetworkResource::class;

    /** Small networks get their address pool created right away. */
    protected function afterCreate(): void
    {
        if ($this->record->subnet()->usableHosts() <= Network::MAX_GENERATED_HOSTS) {
            $this->record->generateAddresses();
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
