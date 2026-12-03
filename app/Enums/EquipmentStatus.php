<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EquipmentStatus: string implements HasColor, HasLabel
{
    case Active = 'active';
    case InRepair = 'in_repair';
    case InStorage = 'in_storage';
    case Retired = 'retired';

    public function getLabel(): string
    {
        return match ($this) {
            self::Active => 'En uso',
            self::InRepair => 'En reparación',
            self::InStorage => 'En almacén',
            self::Retired => 'Dado de baja',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::InRepair => 'warning',
            self::InStorage => 'info',
            self::Retired => 'gray',
        };
    }
}
