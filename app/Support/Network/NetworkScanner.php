<?php

namespace App\Support\Network;

use App\Enums\IpStatus;
use App\Models\IpAddress;
use App\Models\Network;
use InvalidArgumentException;

/**
 * Pings every usable host of a network and records the result on the
 * matching ip_addresses rows. The interesting output is the list of hosts
 * that answer but are marked "available": something is using an address
 * that is not documented, which is a likely IP conflict.
 */
class NetworkScanner
{
    /** Scanning is synchronous in the web request, so keep it to a /22. */
    public const MAX_HOSTS = 1022;

    public function __construct(private Pinger $pinger) {}

    /**
     * @return array{scanned: int, alive: list<string>, undocumented: list<string>, silent_assigned: list<string>}
     */
    public function scan(Network $network): array
    {
        $subnet = $network->subnet();

        if ($subnet->usableHosts() > self::MAX_HOSTS) {
            throw new InvalidArgumentException('Solo se pueden escanear redes de hasta /22 (1022 hosts).');
        }

        $addresses = array_map(Subnet::toAddress(...), iterator_to_array($subnet->hostLongs(), false));
        $results = $this->pinger->pingMany($addresses);

        $rows = $network->ipAddresses()->get()->keyBy('address');
        $now = now();
        $alive = [];
        $undocumented = [];
        $silentAssigned = [];

        foreach ($results as $address => $answered) {
            /** @var IpAddress|null $row */
            $row = $rows->get($address);
            $documented = $row !== null && $row->status !== IpStatus::Available;

            if ($answered) {
                $alive[] = $address;

                if (! $documented) {
                    $undocumented[] = $address;
                }
            } elseif ($row?->status === IpStatus::Assigned) {
                $silentAssigned[] = $address;
            }

            if ($row !== null) {
                $row->forceFill([
                    'last_ping_ok' => $answered,
                    'last_seen_at' => $answered ? $now : $row->last_seen_at,
                ])->saveQuietly();
            }
        }

        return [
            'scanned' => count($results),
            'alive' => $alive,
            'undocumented' => $undocumented,
            'silent_assigned' => $silentAssigned,
        ];
    }
}
