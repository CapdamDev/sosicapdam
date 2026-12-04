<?php

namespace App\Filament\Public\Auth;

use App\Filament\Auth\UserFields;
use App\Filament\Public\Pages\MyTickets;
use Filament\Auth\Http\Responses\Contracts\RegistrationResponse;
use Filament\Auth\Pages\Register;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Optional reporter account. It gets no role, so it can't enter /admin;
 * it only sees the tickets reported while signed in.
 */
class PublicRegister extends Register
{
    public function getHeading(): string|Htmlable|null
    {
        return 'Crear cuenta';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Opcional: sirve para ver el historial y el estado de tus reportes';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getNameFormComponent()->label('Nombre(s)')->maxLength(100),
            TextInput::make('last_name')
                ->label('Apellidos')
                ->maxLength(150),
            UserFields::username(),
            UserFields::email()->helperText('No se envían correos; sirve para que Sistemas te identifique.'),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
        ]);
    }

    public function register(): ?RegistrationResponse
    {
        if (parent::register() === null) {
            return null;
        }

        return new class implements RegistrationResponse
        {
            public function toResponse($request)
            {
                return redirect(MyTickets::getUrl(panel: 'public'));
            }
        };
    }
}
