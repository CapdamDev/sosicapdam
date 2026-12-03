<?php

namespace App\Support\Reports;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Support metrics for a period. Definitions (calendar time):
 * - Recibidos: reported in the period. Resueltos: resolved in the period.
 * - Espera: report → a technician takes it. Solución: report → resolved.
 *   Atención: taken → resolved.
 * - Cumplimiento: resolved within the urgency's target (TicketPriority::targetHours);
 *   unclassified tickets don't count for it.
 * Volumes are small (hundreds a month), so rows are loaded and measured in PHP.
 */
final class TicketReport
{
    /** @var Collection<int, Ticket> */
    private Collection $received;

    /** @var Collection<int, Ticket> */
    private Collection $resolved;

    /** @var array<string, self> */
    private static array $cache = [];

    /**
     * @param  array{assigned_to?: ?int, category?: ?string, directorate_id?: ?int}  $filters
     */
    public function __construct(public readonly ReportPeriod $period, public readonly array $filters = [])
    {
        $base = fn () => $this->filtered(Ticket::query()->with(['assignee', 'equipment', 'directorate', 'department']));

        $this->received = $base()->whereBetween('created_at', [$period->start, $period->end])->get();
        $this->resolved = $base()->whereBetween('resolved_at', [$period->start, $period->end])->get();
    }

    /** Built from the reports page filters; cached per request since several widgets share it. */
    public static function fromFilters(?array $filters): self
    {
        $filters ??= [];
        $period = ReportPeriod::make($filters['period'] ?? 'month', $filters['date'] ?? null, $filters['from'] ?? null, $filters['to'] ?? null);
        $scope = array_filter([
            'assigned_to' => $filters['assigned_to'] ?? null,
            'category' => $filters['category'] ?? null,
            'directorate_id' => $filters['directorate_id'] ?? null,
        ], fn ($value) => filled($value));
        $key = $period->start.'|'.$period->end.'|'.json_encode($scope);

        return self::$cache[$key] ??= new self($period, $scope);
    }

    public static function flushCache(): void
    {
        self::$cache = [];
    }

    /** Applies the técnico / categoría / dirección filters to any ticket query. */
    public function filtered(Builder $query): Builder
    {
        return $query
            ->when($this->filters['assigned_to'] ?? null, fn (Builder $q, $id) => $q->where('assigned_to', $id))
            ->when($this->filters['category'] ?? null, fn (Builder $q, $c) => $q->where('category', $c))
            ->when($this->filters['directorate_id'] ?? null, fn (Builder $q, $id) => $q->where('directorate_id', $id));
    }

    /** @return Collection<int, Ticket> */
    public function received(): Collection
    {
        return $this->received;
    }

    /** @return Collection<int, Ticket> */
    public function resolved(): Collection
    {
        return $this->resolved;
    }

    public static function waitSeconds(Ticket $t): ?int
    {
        return $t->taken_at ? max(0, (int) $t->created_at->diffInSeconds($t->taken_at)) : null;
    }

    public static function resolutionSeconds(Ticket $t): ?int
    {
        return $t->resolved_at ? max(0, (int) $t->created_at->diffInSeconds($t->resolved_at)) : null;
    }

    public static function attentionSeconds(Ticket $t): ?int
    {
        return $t->resolved_at && $t->taken_at ? max(0, (int) $t->taken_at->diffInSeconds($t->resolved_at)) : null;
    }

    /** null when unclassified (no target to compare with). */
    public static function metTarget(Ticket $t): ?bool
    {
        $seconds = self::resolutionSeconds($t);

        return $t->priority && $seconds !== null ? $seconds <= $t->priority->targetHours() * 3600 : null;
    }

    /**
     * @param  Collection<int, Ticket>  $tickets
     * @return list<int>
     */
    private static function values(Collection $tickets, callable $metric): array
    {
        return $tickets->map($metric)->filter(fn ($v) => $v !== null)->values()->all();
    }

    /** @param  Collection<int, Ticket>  $tickets  % resolved within target, null if none classified */
    public static function compliance(Collection $tickets): ?float
    {
        $checked = $tickets->map(fn (Ticket $t) => self::metTarget($t))->filter(fn ($v) => $v !== null);

        return $checked->isEmpty() ? null : round($checked->filter()->count() / $checked->count() * 100, 1);
    }

    /** Headline numbers for the period, with the previous period for comparison. */
    public function summary(): array
    {
        $waits = self::values($this->received, self::waitSeconds(...));
        $resolutions = self::values($this->resolved, self::resolutionSeconds(...));
        $attentions = self::values($this->resolved, self::attentionSeconds(...));

        return [
            'received' => $this->received->count(),
            'resolved' => $this->resolved->count(),
            'received_still_open' => $this->received->filter(fn (Ticket $t) => $t->status->isOpen())->count(),
            'not_taken' => $this->received->whereNull('taken_at')->filter(fn (Ticket $t) => $t->status->isOpen())->count(),
            'unclassified' => $this->received->whereNull('priority')->count(),
            'backlog' => $this->filtered(Ticket::query())->whereIn('status', TicketStatus::open())->count(),
            'wait_avg' => Duration::average($waits),
            'wait_median' => Duration::median($waits),
            'resolution_avg' => Duration::average($resolutions),
            'resolution_median' => Duration::median($resolutions),
            'attention_avg' => Duration::average($attentions),
            'compliance' => self::compliance($this->resolved),
        ];
    }

    /** Previous period's headline numbers (same filters). */
    public function previous(): self
    {
        return new self($this->period->previous(), $this->filters);
    }

    /** Received vs resolved per day / week / month. */
    public function timeline(): array
    {
        $bucket = $this->period->bucket();
        $keyOf = fn (CarbonImmutable $d) => match ($bucket) {
            'day' => $d->format('Y-m-d'),
            'week' => $d->startOfWeek(CarbonImmutable::MONDAY)->format('Y-m-d'),
            'month' => $d->format('Y-m'),
        };

        $labels = [];
        for ($cursor = $this->period->start; $cursor->lessThanOrEqualTo($this->period->end); $cursor = match ($bucket) {
            'day' => $cursor->addDay(), 'week' => $cursor->addWeek(), 'month' => $cursor->addMonth(),
        }) {
            $date = $bucket === 'week' ? $cursor->startOfWeek(CarbonImmutable::MONDAY) : $cursor;
            $labels[$keyOf($date)] = match ($bucket) {
                'day' => $date->locale('es')->translatedFormat('D j'),
                'week' => 'Sem. '.$date->locale('es')->translatedFormat('j M'),
                'month' => ucfirst($date->locale('es')->translatedFormat('M Y')),
            };
        }

        $count = fn (Collection $tickets, string $field) => $tickets
            ->countBy(fn (Ticket $t) => $keyOf(CarbonImmutable::instance($t->{$field})));

        $received = $count($this->received, 'created_at');
        $resolved = $count($this->resolved, 'resolved_at');

        return [
            'labels' => array_values($labels),
            'received' => array_map(fn ($k) => $received[$k] ?? 0, array_keys($labels)),
            'resolved' => array_map(fn ($k) => $resolved[$k] ?? 0, array_keys($labels)),
        ];
    }

    /** Tickets received per weekday (Mon..Sun) and per hour of day: when demand peaks. */
    public function demand(): array
    {
        $weekdays = array_fill(1, 7, 0);
        $hours = array_fill(0, 24, 0);

        foreach ($this->received as $t) {
            $weekdays[$t->created_at->dayOfWeekIso]++;
            $hours[$t->created_at->hour]++;
        }

        return ['weekdays' => array_values($weekdays), 'hours' => $hours];
    }

    /** One row per technician who resolved or holds tickets. */
    public function technicians(): array
    {
        $open = $this->filtered(Ticket::query())->whereIn('status', TicketStatus::open())
            ->whereNotNull('assigned_to')->selectRaw('assigned_to, count(*) as total')->groupBy('assigned_to')
            ->pluck('total', 'assigned_to');

        $rows = $this->resolved->whereNotNull('assigned_to')->groupBy('assigned_to')
            ->map(function (Collection $tickets) use ($open): array {
                $tech = $tickets->first()->assignee;

                return [
                    'key' => 'u'.$tech->id,
                    'name' => $tech->name,
                    'resolved' => $tickets->count(),
                    'resolution_avg' => Duration::average(self::values($tickets, self::resolutionSeconds(...))),
                    'resolution_median' => Duration::median(self::values($tickets, self::resolutionSeconds(...))),
                    'attention_avg' => Duration::average(self::values($tickets, self::attentionSeconds(...))),
                    'wait_avg' => Duration::average(self::values($tickets, self::waitSeconds(...))),
                    'compliance' => self::compliance($tickets),
                    'open' => (int) ($open[$tech->id] ?? 0),
                ];
            });

        // Technicians with open tickets but nothing resolved in the period.
        $missing = $open->keys()->diff($rows->keys());
        if ($missing->isNotEmpty()) {
            foreach (User::query()->whereKey($missing)->get() as $tech) {
                $rows[$tech->id] = ['key' => 'u'.$tech->id, 'name' => $tech->name, 'resolved' => 0, 'resolution_avg' => null,
                    'resolution_median' => null, 'attention_avg' => null, 'wait_avg' => null, 'compliance' => null, 'open' => (int) $open[$tech->id]];
            }
        }

        return $rows->sortBy([['resolved', 'desc'], ['resolution_avg', 'asc']])->values()
            ->map(fn (array $row, int $i) => ['rank' => $i + 1] + $row)->all();
    }

    /** Topics by number of reports, with how long they took to solve. */
    public function topics(): array
    {
        $total = max($this->received->count(), 1);
        $resolvedByTopic = $this->resolved->groupBy(fn (Ticket $t) => $t->topic->value);

        return $this->received->groupBy(fn (Ticket $t) => $t->topic->value)
            ->map(fn (Collection $tickets, string $topic) => [
                'key' => $topic,
                'topic' => $tickets->first()->topic->getLabel(),
                'category' => $tickets->first()->category->getLabel(),
                'received' => $tickets->count(),
                'share' => round($tickets->count() / $total * 100, 1),
                'resolution_avg' => Duration::average(self::values($resolvedByTopic[$topic] ?? collect(), self::resolutionSeconds(...))),
            ])
            ->sortByDesc('received')->values()->all();
    }

    /** Direcciones / departamentos that report the most. */
    public function areas(): array
    {
        return $this->received
            ->groupBy(fn (Ticket $t) => ($t->directorate_label ?? 'Sin dirección').'|'.($t->area ?? 'Sin departamento'))
            ->map(function (Collection $tickets, string $key): array {
                [$directorate, $area] = explode('|', $key, 2);

                return ['key' => md5($key), 'directorate' => $directorate, 'area' => $area, 'received' => $tickets->count(),
                    'open' => $tickets->filter(fn (Ticket $t) => $t->status->isOpen())->count()];
            })
            ->sortByDesc('received')->values()->all();
    }

    /** PCs with the most reports in the period (repeat offenders). */
    public function equipment(): array
    {
        return $this->received->whereNotNull('equipment_id')->groupBy('equipment_id')
            ->map(fn (Collection $tickets) => [
                'key' => 'e'.$tickets->first()->equipment_id,
                'equipment_id' => $tickets->first()->equipment_id,
                'inventory_number' => $tickets->first()->equipment?->inventory_number,
                'hostname' => $tickets->first()->equipment?->hostname,
                'assigned_to' => $tickets->first()->equipment?->assigned_to,
                'received' => $tickets->count(),
                'topics' => $tickets->map(fn (Ticket $t) => $t->topic->getLabel())->unique()->implode(', '),
            ])
            ->sortByDesc('received')->values()->all();
    }

    /** Per urgency: volume, time to solve and compliance with its target. */
    public function priorities(): array
    {
        $rows = [];

        foreach ([...TicketPriority::cases(), null] as $priority) {
            $received = $this->received->filter(fn (Ticket $t) => $t->priority === $priority);
            $resolved = $this->resolved->filter(fn (Ticket $t) => $t->priority === $priority);

            $rows[] = [
                'key' => $priority?->value ?? 'none',
                'priority' => $priority?->getLabel() ?? 'Sin clasificar',
                'color' => $priority?->getColor() ?? 'gray',
                'target' => $priority ? $priority->targetHours().' h' : '-',
                'received' => $received->count(),
                'resolved' => $resolved->count(),
                'resolution_avg' => Duration::average(self::values($resolved, self::resolutionSeconds(...))),
                'compliance' => $priority ? self::compliance($resolved) : null,
            ];
        }

        return $rows;
    }

    /** Rows for the CSV export: every ticket received or resolved in the period. */
    public function exportRows(): array
    {
        return $this->received->merge($this->resolved)->unique('id')->sortBy('created_at')->values()
            ->map(fn (Ticket $t) => [
                'Folio' => $t->folio,
                'Reportado' => $t->created_at?->format('Y-m-d H:i'),
                'Tomado' => $t->taken_at?->format('Y-m-d H:i'),
                'Resuelto' => $t->resolved_at?->format('Y-m-d H:i'),
                'Estado' => $t->status->getLabel(),
                'Urgencia' => $t->priority?->getLabel(),
                'Meta (h)' => $t->priority?->targetHours(),
                'Cumplió meta' => match (self::metTarget($t)) {
                    true => 'Sí', false => 'No', null => ''
                },
                'Categoría' => $t->category->getLabel(),
                'Tema' => $t->topic->getLabel(),
                'Técnico' => $t->assignee?->name,
                'Dirección' => $t->directorate_label,
                'Departamento' => $t->area,
                'Equipo' => $t->equipment?->inventory_number ?? $t->equipment_reference,
                'Espera (min)' => ($s = self::waitSeconds($t)) !== null ? round($s / 60) : null,
                'Solución (min)' => ($s = self::resolutionSeconds($t)) !== null ? round($s / 60) : null,
                'Atención (min)' => ($s = self::attentionSeconds($t)) !== null ? round($s / 60) : null,
            ])->all();
    }

    public static function categoryOptions(): array
    {
        return collect(TicketCategory::cases())->mapWithKeys(fn (TicketCategory $c) => [$c->value => $c->getLabel()])->all();
    }
}
