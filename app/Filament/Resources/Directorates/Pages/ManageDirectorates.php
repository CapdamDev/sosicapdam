<?php

namespace App\Filament\Resources\Directorates\Pages;

use App\Filament\Resources\Directorates\DirectorateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDirectorates extends ManageRecords
{
    protected static string $resource = DirectorateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
