<?php

namespace App\Filament\Resources\MailAccounts\Schemas;

use Filament\Forms\Components\TextInput;

/** Typed in GB (as Hostinger shows it), stored in MB. */
final class SizeInput
{
    public static function make(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->numeric()
            ->minValue(0)
            ->step(0.01)
            ->suffix('GB')
            ->formatStateUsing(fn ($state) => $state === null ? null : round($state / 1024, 2))
            ->dehydrateStateUsing(fn ($state) => blank($state) ? null : (int) round((float) $state * 1024));
    }
}
