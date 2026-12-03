<?php

namespace App\Support\Network;

use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Process;

/**
 * Checks whether hosts answer ICMP echo using the system `ping` binary
 * (Linux iputils syntax). Runs on the web server, so it only reaches hosts
 * routable from that machine, and a host with ICMP blocked looks "down".
 */
class Pinger
{
    /** How many pings run at the same time when scanning. */
    public const CONCURRENCY = 64;

    public function isAlive(string $address, int $timeoutSeconds = 1): bool
    {
        return $this->pingMany([$address], $timeoutSeconds)[$address];
    }

    /**
     * @param  iterable<string>  $addresses
     * @return array<string, bool> address => answered
     */
    public function pingMany(iterable $addresses, int $timeoutSeconds = 1): array
    {
        $results = [];
        $valid = [];

        foreach ($addresses as $address) {
            if (Subnet::isValidAddress($address)) {
                $valid[] = $address;
            } else {
                $results[$address] = false;
            }
        }

        foreach (array_chunk($valid, self::CONCURRENCY) as $chunk) {
            $pool = Process::pool(function (Pool $pool) use ($chunk, $timeoutSeconds): void {
                foreach ($chunk as $address) {
                    $pool->as($address)
                        ->timeout($timeoutSeconds + 2)
                        ->command(['ping', '-c', '1', '-W', (string) $timeoutSeconds, $address]);
                }
            })->start()->wait();

            foreach ($chunk as $address) {
                $results[$address] = $pool[$address]->successful();
            }
        }

        return $results;
    }
}
