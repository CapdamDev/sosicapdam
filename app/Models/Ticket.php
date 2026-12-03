<?php

namespace App\Models;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\TicketTopic;
use App\Support\Tickets\ReporterNotifier;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'requester_user_id', 'category', 'topic', 'requester_first_name', 'requester_last_name', 'requester_phone',
    'equipment_reference', 'directorate_id', 'directorate_name', 'department_id', 'area_name', 'description',
    'priority', 'status', 'assigned_to', 'equipment_id', 'resolution',
])]
#[Hidden(['access_code', 'requester_ip'])]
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
            $ticket->access_code ??= self::newAccessCode();

            $ticket->equipment_id ??= self::matchEquipment($ticket->equipment_reference)?->id
                ?? self::matchEquipmentByResponsible($ticket->requester_name)?->id;
        });

        // Keep the reporter's account informed (bell in "Mis tickets").
        static::updated(function (Ticket $ticket): void {
            if ($ticket->requester_user_id !== null && $ticket->wasChanged(['status', 'assigned_to'])) {
                app(ReporterNotifier::class)->notify($ticket);
            }
        });

        static::created(function (Ticket $ticket): void {
            $ticket->forceFill(['folio' => sprintf('TK-%05d', $ticket->id)])->saveQuietly();
        });

        // "saving" runs before "creating", so defaults that later checks rely on go here.
        static::saving(function (Ticket $ticket): void {
            $ticket->status ??= TicketStatus::New;
            $ticket->category = $ticket->topic->category();

            // A department always implies its dirección.
            if ($ticket->department_id !== null && $ticket->isDirty('department_id')) {
                $ticket->directorate_id = Department::query()->whereKey($ticket->department_id)->value('directorate_id') ?? $ticket->directorate_id;
            }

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

    /**
     * Fallback when the typed PC isn't recognised: the reporter's full name
     * equals the Responsable of exactly one PC. Ambiguous names link nothing.
     * The comparison is case and accent insensitive (MySQL collation).
     */
    public static function matchEquipmentByResponsible(?string $fullName): ?Equipment
    {
        $fullName = Str::squish((string) $fullName);

        if ($fullName === '') {
            return null;
        }

        $matches = Equipment::query()->where('assigned_to', $fullName)->limit(2)->get();

        return $matches->count() === 1 ? $matches->first() : null;
    }

    /** No 0/O, 1/I/L: the code is read aloud and copied by hand. */
    private const ACCESS_CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public static function newAccessCode(): string
    {
        $code = '';

        for ($i = 0; $i < 8; $i++) {
            $code .= self::ACCESS_CODE_ALPHABET[random_int(0, strlen(self::ACCESS_CODE_ALPHABET) - 1)];
        }

        return $code;
    }

    /** "K7QPM3XA" shown as "K7QP-M3XA". */
    public static function formatAccessCode(string $code): string
    {
        return substr($code, 0, 4).'-'.substr($code, 4);
    }

    public function getFormattedAccessCodeAttribute(): ?string
    {
        return $this->access_code ? self::formatAccessCode($this->access_code) : null;
    }

    /** Accepts the code with or without dash/spaces and in any case. */
    public function accessCodeMatches(string $input): bool
    {
        $normalized = strtoupper(preg_replace('/[\s-]/', '', $input));

        return $this->access_code !== null && hash_equals($this->access_code, $normalized);
    }

    /**
     * Portal account of the person who reported it (optional).
     *
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return BelongsTo<Directorate, $this> */
    public function directorate(): BelongsTo
    {
        return $this->belongsTo(Directorate::class);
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

    /** Departamento: from the catalog, or as typed. */
    public function getAreaAttribute(): ?string
    {
        return $this->department?->name ?? $this->area_name;
    }

    /** Dirección: from the catalog, or as typed. */
    public function getDirectorateLabelAttribute(): ?string
    {
        return $this->directorate?->name ?? $this->directorate_name;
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
