<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TicketStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Waiting = 'waiting';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Nuevo',
            self::InProgress => 'En proceso',
            self::Waiting => 'En espera',
            self::Resolved => 'Resuelto',
            self::Closed => 'Cerrado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'danger',
            self::InProgress => 'warning',
            self::Waiting => 'gray',
            self::Resolved => 'success',
            self::Closed => 'gray',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::New, self::InProgress, self::Waiting], true);
    }

    /** @return list<self> */
    public static function open(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => $s->isOpen()));
    }
}
