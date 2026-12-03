<?php

namespace App\Support\Network;

use InvalidArgumentException;

/**
 * Immutable IPv4 subnet with the calculations used by the network calculator
 * and the IP address management screens. All math is done on unsigned 32-bit
 * integers (PHP ints are 64-bit, so no sign issues).
 */
final class Subnet
{
    public readonly int $networkLong;

    public readonly int $prefix;

    public function __construct(string $address, int $prefix)
    {
        if ($prefix < 0 || $prefix > 32) {
            throw new InvalidArgumentException('El prefijo debe estar entre 0 y 32.');
        }

        $this->prefix = $prefix;
        $this->networkLong = self::toLong($address) & self::maskLong($prefix);
    }

    /**
     * Accepts "192.168.1.0/24", "192.168.1.10/255.255.255.0" or
     * "192.168.1.10 255.255.255.0". A bare address is treated as /32.
     */
    public static function parse(string $input): self
    {
        $input = trim($input);
        $parts = preg_split('#\s*[/\s]\s*#', $input, 2);
        $address = $parts[0];
        $mask = $parts[1] ?? '32';

        $prefix = ctype_digit($mask) ? (int) $mask : self::maskToPrefix($mask);

        return new self($address, $prefix);
    }

    public static function isValidAddress(string $address): bool
    {
        return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
    }

    public static function toLong(string $address): int
    {
        if (! self::isValidAddress($address)) {
            throw new InvalidArgumentException("Dirección IPv4 inválida: {$address}");
        }

        return ip2long($address);
    }

    public static function toAddress(int $long): string
    {
        return long2ip($long);
    }

    public static function maskLong(int $prefix): int
    {
        return $prefix === 0 ? 0 : (0xFFFFFFFF << (32 - $prefix)) & 0xFFFFFFFF;
    }

    public static function maskToPrefix(string $mask): int
    {
        $long = self::toLong($mask);
        $prefix = substr_count(decbin($long), '1');

        if (self::maskLong($prefix) !== $long) {
            throw new InvalidArgumentException("Máscara de subred no contigua: {$mask}");
        }

        return $prefix;
    }

    public function network(): string
    {
        return self::toAddress($this->networkLong);
    }

    public function broadcastLong(): int
    {
        return $this->networkLong | (~self::maskLong($this->prefix) & 0xFFFFFFFF);
    }

    public function broadcast(): string
    {
        return self::toAddress($this->broadcastLong());
    }

    public function mask(): string
    {
        return self::toAddress(self::maskLong($this->prefix));
    }

    public function wildcard(): string
    {
        return self::toAddress(~self::maskLong($this->prefix) & 0xFFFFFFFF);
    }

    public function cidr(): string
    {
        return "{$this->network()}/{$this->prefix}";
    }

    /** Total addresses in the block, including network and broadcast. */
    public function size(): int
    {
        return 2 ** (32 - $this->prefix);
    }

    /** Usable host addresses (RFC 3021: /31 has 2, /32 has 1). */
    public function usableHosts(): int
    {
        return match (true) {
            $this->prefix === 32 => 1,
            $this->prefix === 31 => 2,
            default => $this->size() - 2,
        };
    }

    public function firstHostLong(): int
    {
        return $this->prefix >= 31 ? $this->networkLong : $this->networkLong + 1;
    }

    public function lastHostLong(): int
    {
        return $this->prefix >= 31 ? $this->broadcastLong() : $this->broadcastLong() - 1;
    }

    public function firstHost(): string
    {
        return self::toAddress($this->firstHostLong());
    }

    public function lastHost(): string
    {
        return self::toAddress($this->lastHostLong());
    }

    public function contains(string $address): bool
    {
        $long = self::toLong($address);

        return $long >= $this->networkLong && $long <= $this->broadcastLong();
    }

    public function isUsableHost(string $address): bool
    {
        $long = self::toLong($address);

        return $long >= $this->firstHostLong() && $long <= $this->lastHostLong();
    }

    public function overlaps(self $other): bool
    {
        return $this->networkLong <= $other->broadcastLong()
            && $other->networkLong <= $this->broadcastLong();
    }

    public function addressClass(): string
    {
        $firstOctet = $this->networkLong >> 24;

        return match (true) {
            $firstOctet < 128 => 'A',
            $firstOctet < 192 => 'B',
            $firstOctet < 224 => 'C',
            $firstOctet < 240 => 'D (multicast)',
            default => 'E (reservada)',
        };
    }

    public function isPrivate(): bool
    {
        foreach (['10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16'] as $range) {
            if (self::parse($range)->contains($this->network())) {
                return true;
            }
        }

        return false;
    }

    /**
     * Yields every usable host address as an integer.
     *
     * @return \Generator<int, int>
     */
    public function hostLongs(): \Generator
    {
        for ($long = $this->firstHostLong(); $long <= $this->lastHostLong(); $long++) {
            yield $long;
        }
    }

    /**
     * Splits the subnet into equal subnets of the given prefix.
     *
     * @return list<self>
     */
    public function split(int $newPrefix, int $limit = 256): array
    {
        if ($newPrefix < $this->prefix || $newPrefix > 32) {
            throw new InvalidArgumentException("El nuevo prefijo debe estar entre {$this->prefix} y 32.");
        }

        $step = 2 ** (32 - $newPrefix);
        $subnets = [];

        for ($long = $this->networkLong; $long <= $this->broadcastLong() && count($subnets) < $limit; $long += $step) {
            $subnets[] = new self(self::toAddress($long), $newPrefix);
        }

        return $subnets;
    }

    /** @return array<string, string|int> */
    public function toArray(): array
    {
        return [
            'cidr' => $this->cidr(),
            'network' => $this->network(),
            'mask' => $this->mask(),
            'wildcard' => $this->wildcard(),
            'prefix' => $this->prefix,
            'broadcast' => $this->broadcast(),
            'first_host' => $this->firstHost(),
            'last_host' => $this->lastHost(),
            'size' => $this->size(),
            'usable_hosts' => $this->usableHosts(),
            'class' => $this->addressClass(),
            'scope' => $this->isPrivate() ? 'Privada (RFC 1918)' : 'Pública',
        ];
    }
}
