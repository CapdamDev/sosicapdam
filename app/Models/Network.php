<?php

namespace App\Models;

use App\Enums\IpStatus;
use App\Support\Network\Subnet;
use Database\Factories\NetworkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

#[Fillable([
    'name', 'network_address', 'prefix', 'gateway', 'dns_primary',
    'dns_secondary', 'vlan_id', 'location', 'description',
])]
class Network extends Model
{
    /** @use HasFactory<NetworkFactory> */
    use HasFactory;

    /** Largest block whose addresses we materialise as rows (a /20). */
    public const MAX_GENERATED_HOSTS = 4094;

    protected function casts(): array
    {
        return [
            'prefix' => 'integer',
            'vlan_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Always store the real network address, even if a host IP was typed.
        static::saving(function (Network $network): void {
            $network->network_address = $network->subnet()->network();
        });
    }

    /** @return HasMany<IpAddress, $this> */
    public function ipAddresses(): HasMany
    {
        return $this->hasMany(IpAddress::class);
    }

    public function subnet(): Subnet
    {
        return new Subnet($this->network_address, (int) $this->prefix);
    }

    public function getCidrAttribute(): string
    {
        return "{$this->network_address}/{$this->prefix}";
    }

    /**
     * Creates a row for every usable host that does not exist yet. The gateway
     * (if inside the range) is created as reserved. Returns how many rows were added.
     */
    public function generateAddresses(): int
    {
        $subnet = $this->subnet();

        if ($subnet->usableHosts() > self::MAX_GENERATED_HOSTS) {
            throw new InvalidArgumentException(
                'La red es demasiado grande para generar todas sus IPs (máximo /20).'
            );
        }

        $existing = $this->ipAddresses()->pluck('address_long')->flip();
        $gatewayLong = $this->gateway ? Subnet::toLong($this->gateway) : null;
        $now = now();
        $rows = [];

        foreach ($subnet->hostLongs() as $long) {
            if ($existing->has($long)) {
                continue;
            }

            $isGateway = $long === $gatewayLong;

            $rows[] = [
                'network_id' => $this->id,
                'address' => Subnet::toAddress($long),
                'address_long' => $long,
                'status' => $isGateway ? IpStatus::Reserved->value : IpStatus::Available->value,
                'description' => $isGateway ? 'Puerta de enlace' : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::transaction(function () use ($rows): void {
            foreach (array_chunk($rows, 500) as $chunk) {
                IpAddress::query()->insert($chunk);
            }
        });

        return count($rows);
    }

    /**
     * Lowest usable address that is not assigned or reserved. Addresses without
     * a row yet count as free, so this works before generateAddresses() runs.
     */
    public function nextAvailableAddress(): ?string
    {
        $subnet = $this->subnet();
        $taken = $this->ipAddresses()
            ->where('status', '!=', IpStatus::Available)
            ->pluck('address_long')
            ->flip();
        $gatewayLong = $this->gateway ? Subnet::toLong($this->gateway) : null;

        foreach ($subnet->hostLongs() as $long) {
            if ($long !== $gatewayLong && ! $taken->has($long)) {
                return Subnet::toAddress($long);
            }
        }

        return null;
    }

    /** @return array{total: int, assigned: int, reserved: int, available: int, percent_used: float} */
    public function usage(): array
    {
        $total = $this->subnet()->usableHosts();
        $counts = $this->ipAddresses()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $assigned = (int) ($counts[IpStatus::Assigned->value] ?? 0);
        $reserved = (int) ($counts[IpStatus::Reserved->value] ?? 0);
        $used = $assigned + $reserved;

        return [
            'total' => $total,
            'assigned' => $assigned,
            'reserved' => $reserved,
            'available' => max($total - $used, 0),
            'percent_used' => $total > 0 ? round($used / $total * 100, 1) : 0.0,
        ];
    }

    /** Finds the registered network whose range contains the address. */
    public static function containing(string $address): ?self
    {
        $long = Subnet::toLong($address);

        return static::all()->first(
            fn (Network $network) => $long >= $network->subnet()->networkLong
                && $long <= $network->subnet()->broadcastLong()
        );
    }
}
