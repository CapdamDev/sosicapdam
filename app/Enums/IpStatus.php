<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum IpStatus: string implements HasColor, HasLabel
{
    case Available = 'available';
    case Assigned = 'assigned';
    case Reserved = 'reserved';

    public function getLabel(): string
    {
        return match ($this) {
            self::Available => 'Disponible',
            self::Assigned => 'Asignada',
            self::Reserved => 'Reservada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Assigned => 'danger',
            self::Reserved => 'warning',
        };
    }
}
