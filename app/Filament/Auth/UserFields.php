<?php

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Forms\Components\TextInput;

/** Username (required, used to sign in) and email (optional) fields, shared by registration and the Usuarios form. */
final class UserFields
{
    /** Capitals are accepted and saved lowercase. */
    public const USERNAME_PATTERN = '/^[a-z0-9._-]{3,50}$/i';

    public static function username(): TextInput
    {
        return TextInput::make('username')
            ->label('Usuario')
            ->helperText('Con este nombre se inicia sesión. Letras sin acentos, números, punto, guion o guion bajo (3 a 50). Se guarda en minúsculas.')
            ->required()
            ->minLength(3)
            ->maxLength(50)
            ->dehydrateStateUsing(fn (?string $state) => User::normalizeUsername($state))
            ->rule('regex:'.self::USERNAME_PATTERN)
            ->validationMessages(['regex' => 'Usa solo letras sin acentos, números, punto, guion o guion bajo, sin espacios.'])
            ->unique(User::class, 'username', ignoreRecord: true)
            ->autocomplete('username');
    }

    public static function email(): TextInput
    {
        return TextInput::make('email')
            ->label('Correo electrónico (opcional)')
            ->email()
            ->nullable()
            ->maxLength(255)
            ->unique(User::class, 'email', ignoreRecord: true);
    }
}
