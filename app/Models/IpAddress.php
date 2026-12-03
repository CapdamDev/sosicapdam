<?php

namespace App\Models;

use App\Enums\IpStatus;
use App\Support\Network\Subnet;
use Database\Factories\IpAddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'network_id', 'address', 'status', 'equipment_id', 'hostname',
    'description', 'last_seen_at', 'last_ping_ok',
])]
class IpAddress extends Model
{
    /** @use HasFactory<IpAddressFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => IpStatus::class,
            'last_seen_at' => 'datetime',
            'last_ping_ok' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (IpAddress $ip): void {
            $ip->address_long = Subnet::toLong($ip->address);

            // Linking a device always means the address is in use.
            if ($ip->equipment_id !== null) {
                $ip->status = IpStatus::Assigned;
            }
        });
    }

    /** @return BelongsTo<Network, $this> */
    public function network(): BelongsTo
    {
        return $this->belongsTo(Network::class);
    }

    /** @return BelongsTo<Equipment, $this> */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    /** Puts the address back in the pool, clearing its assignment. */
    public function release(): void
    {
        $this->update([
            'status' => IpStatus::Available,
            'equipment_id' => null,
            'hostname' => null,
            'description' => null,
        ]);
    }
}
