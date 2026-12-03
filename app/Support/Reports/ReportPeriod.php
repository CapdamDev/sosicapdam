<?php

namespace App\Support\Reports;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/** A reporting window: week, fortnight, month, quarter, year or custom range. */
final readonly class ReportPeriod
{
    public const TYPES = [
        'week' => 'Semanal',
        'fortnight' => 'Quincenal',
        'month' => 'Mensual',
        'quarter' => 'Trimestral',
        'year' => 'Anual',
        'custom' => 'Personalizado',
    ];

    private function __construct(
        public string $type,
        public CarbonImmutable $start,
        public CarbonImmutable $end,
    ) {}

    /** The period of $type that contains $reference (custom uses $from..$to). */
    public static function make(string $type, mixed $reference = null, mixed $from = null, mixed $to = null): self
    {
        $date = CarbonImmutable::parse($reference ?? 'today')->startOfDay();

        return match ($type) {
            'week' => new self($type, $date->startOfWeek(CarbonImmutable::MONDAY), $date->endOfWeek(CarbonImmutable::SUNDAY)),
            'fortnight' => $date->day <= 15
                ? new self($type, $date->startOfMonth(), $date->setDay(15)->endOfDay())
                : new self($type, $date->setDay(16), $date->endOfMonth()),
            'month' => new self($type, $date->startOfMonth(), $date->endOfMonth()),
            'quarter' => new self($type, $date->startOfQuarter(), $date->endOfQuarter()),
            'year' => new self($type, $date->startOfYear(), $date->endOfYear()),
            'custom' => self::custom($from ?? $date, $to ?? $date),
            default => throw new InvalidArgumentException("Periodo desconocido: {$type}"),
        };
    }

    private static function custom(mixed $from, mixed $to): self
    {
        $start = CarbonImmutable::parse($from)->startOfDay();
        $end = CarbonImmutable::parse($to)->endOfDay();

        return $end->lessThan($start) ? new self('custom', $end->startOfDay(), $start->endOfDay()) : new self('custom', $start, $end);
    }

    /** The period right before, of the same length (for comparisons). */
    public function previous(): self
    {
        if ($this->type === 'custom') {
            $days = (int) $this->start->diffInDays($this->end->addSecond());

            return new self('custom', $this->start->subDays($days), $this->start->subSecond());
        }

        return self::make($this->type, $this->start->subDay());
    }

    public function next(): self
    {
        return $this->type === 'custom'
            ? new self('custom', $this->end->addSecond(), $this->end->addSecond()->addDays((int) $this->start->diffInDays($this->end->addSecond()))->subSecond())
            : self::make($this->type, $this->end->addDay());
    }

    public function contains(?CarbonImmutable $moment): bool
    {
        return $moment !== null && $moment->betweenIncluded($this->start, $this->end);
    }

    /** Chart buckets: days up to ~2 months, weeks up to ~6 months, months beyond. */
    public function bucket(): string
    {
        $days = $this->start->diffInDays($this->end);

        return match (true) {
            $days <= 62 => 'day',
            $days <= 186 => 'week',
            default => 'month',
        };
    }

    public function label(): string
    {
        $start = $this->start->locale('es');
        $end = $this->end->locale('es');

        return match ($this->type) {
            'month' => ucfirst($start->translatedFormat('F Y')),
            'year' => $start->format('Y'),
            'quarter' => 'T'.$start->quarter.' '.$start->format('Y').' ('.$start->translatedFormat('M').' – '.$end->translatedFormat('M').')',
            default => $start->isSameDay($end)
                ? $start->translatedFormat('j \d\e F Y')
                : $start->translatedFormat($start->isSameYear($end) ? 'j \d\e M' : 'j \d\e M Y').' – '.$end->translatedFormat('j \d\e M Y'),
        };
    }
}
