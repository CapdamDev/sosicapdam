<?php

namespace App\Filament\Resources\MailAccounts\Pages;

use App\Filament\Resources\MailAccounts\Actions\MailAccountActions;
use App\Filament\Resources\MailAccounts\MailAccountResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMailAccount extends ViewRecord
{
    protected static string $resource = MailAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            MailAccountActions::updateUsage()->after(fn () => $this->refreshFormData([])),
            MailAccountActions::logBackup()->after(fn () => $this->dispatch('refreshRelationManagers')),
            EditAction::make(),
        ];
    }
}
