<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/** Urgency, set by the technician (never by the person reporting). */
enum TicketPriority: string implements HasColor, HasDescription, HasIcon, HasLabel
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Urgent = 'urgent';

    public function getLabel(): string
    {
        return match ($this) {
            self::Low => 'Baja',
            self::Medium => 'Media',
            self::High => 'Alta',
            self::Urgent => 'Urgente',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Low => 'Puede esperar; no impide trabajar',
            self::Medium => 'Afecta el trabajo pero hay alternativa',
            self::High => 'Impide trabajar a una persona',
            self::Urgent => 'Detiene un área o un servicio crítico',
        };
    }

    /**
     * Target time to solve, from report to resolution, in calendar hours.
     * Used by the reports to measure compliance.
     */
    public function targetHours(): int
    {
        return match ($this) {
            self::Urgent => 4,
            self::High => 8,
            self::Medium => 24,
            self::Low => 72,
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Low => 'gray',
            self::Medium => 'info',
            self::High => 'warning',
            self::Urgent => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Low => 'heroicon-o-arrow-down',
            self::Medium => 'heroicon-o-minus',
            self::High => 'heroicon-o-arrow-up',
            self::Urgent => 'heroicon-o-fire',
        };
    }

    /** Sort weight: higher is more urgent. */
    public function weight(): int
    {
        return match ($this) {
            self::Low => 1,
            self::Medium => 2,
            self::High => 3,
            self::Urgent => 4,
        };
    }
}
