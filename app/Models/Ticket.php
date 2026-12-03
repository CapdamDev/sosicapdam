<?php

namespace App\Models;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\TicketTopic;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'category', 'topic', 'requester_first_name', 'requester_last_name', 'requester_phone',
    'equipment_reference', 'department_id', 'area_name', 'direction', 'description',
    'priority', 'status', 'assigned_to', 'equipment_id', 'resolution',
])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'category' => TicketCategory::class,
            'topic' => TicketTopic::class,
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'taken_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket): void {
            $ticket->equipment_id ??= self::matchEquipment($ticket->equipment_reference)?->id;
        });

        static::created(function (Ticket $ticket): void {
            $ticket->forceFill(['folio' => sprintf('TK-%05d', $ticket->id)])->saveQuietly();
        });

        // "saving" runs before "creating", so defaults that later checks rely on go here.
        static::saving(function (Ticket $ticket): void {
            $ticket->status ??= TicketStatus::New;
            $ticket->category = $ticket->topic->category();

            if ($ticket->assigned_to !== null && $ticket->taken_at === null) {
                $ticket->taken_at = now();
            }

            $isDone = ! $ticket->status->isOpen();

            if ($isDone && $ticket->resolved_at === null) {
                $ticket->resolved_at = now();
            } elseif (! $isDone) {
                $ticket->resolved_at = null;
            }
        });
    }

    /** Tries to recognise the PC the person typed (hostname, inventory number or serial). */
    public static function matchEquipment(?string $reference): ?Equipment
    {
        $reference = Str::squish((string) $reference);

        if ($reference === '') {
            return null;
        }

        return Equipment::query()
            ->where(fn ($q) => $q
                ->where('hostname', $reference)
                ->orWhere('inventory_number', $reference)
                ->orWhere('serial_number', $reference))
            ->first();
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return BelongsTo<Equipment, $this> */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function getRequesterNameAttribute(): string
    {
        return trim("{$this->requester_first_name} {$this->requester_last_name}");
    }

    public function getAreaAttribute(): ?string
    {
        return $this->department?->name ?? $this->area_name;
    }

    public function take(User $technician): void
    {
        $this->update([
            'assigned_to' => $technician->id,
            'status' => TicketStatus::InProgress,
        ]);
    }

    public function resolve(string $resolution): void
    {
        $this->update([
            'status' => TicketStatus::Resolved,
            'resolution' => $resolution,
        ]);
    }
}
