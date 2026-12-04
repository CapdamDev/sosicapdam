<?php

namespace App\Filament\Public\Auth;

use App\Filament\Auth\SignsInWithUsername;
use App\Filament\Public\Pages\MyTickets;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Illuminate\Contracts\Support\Htmlable;

/** Reporter login: lands on "Mis tickets" instead of the report form at "/". */
class PublicLogin extends Login
{
    use SignsInWithUsername;

    public function getHeading(): string|Htmlable|null
    {
        return 'Iniciar sesión';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Para consultar tus tickets de soporte';
    }

    public function authenticate(): ?LoginResponse
    {
        if (parent::authenticate() === null) {
            return null;
        }

        return new class implements LoginResponse
        {
            public function toResponse($request)
            {
                return redirect()->intended(MyTickets::getUrl(panel: 'public'));
            }
        };
    }
}
