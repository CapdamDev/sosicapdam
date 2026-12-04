<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login;

/** Login of the staff panel (/admin) with username. */
class StaffLogin extends Login
{
    use SignsInWithUsername;
}
