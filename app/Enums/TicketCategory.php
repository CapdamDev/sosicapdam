<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum TicketCategory: string implements HasColor, HasDescription, HasIcon, HasLabel
{
    case General = 'general';
    case Software = 'software';

    public function getLabel(): string
    {
        return match ($this) {
            self::General => 'Soporte general',
            self::Software => 'Software',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::General => 'Internet, red, Empress System, AGUACOM, equipo, impresoras',
            self::Software => 'Programación, accesos, credenciales, contraseñas',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::General => 'heroicon-o-wrench-screwdriver',
            self::Software => 'heroicon-o-code-bracket',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::General => 'info',
            self::Software => 'primary',
        };
    }

    /** @return array<string, string> topic value => label */
    public function topicOptions(): array
    {
        return collect(TicketTopic::cases())
            ->filter(fn (TicketTopic $topic) => $topic->category() === $this)
            ->mapWithKeys(fn (TicketTopic $topic) => [$topic->value => $topic->getLabel()])
            ->all();
    }
}
