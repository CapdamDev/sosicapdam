<?php

namespace App\Support\Import;

use App\Enums\EquipmentStatus;
use App\Enums\EquipmentType;
use App\Enums\IpStatus;
use App\Models\Equipment;
use App\Models\IpAddress;
use App\Models\Network;
use App\Support\Network\Subnet;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Imports the "Computadoras" list exported from GLPI (CSV, Spanish headers).
 *
 * Idempotent: equipment is matched by serial number (or by hostname when the
 * serial is missing), so re-importing a newer export updates instead of
 * duplicating. GLPI's "UUID" column carries the IP address in CAPDAM's export.
 *
 * A dry run executes exactly the same code inside a transaction that is rolled
 * back, so the preview always matches the real import.
 */
class GlpiInventoryImporter
{
    /** Normalised GLPI header => internal key. */
    private const HEADERS = [
        'nombre' => 'name',
        'usuario alterno' => 'user',
        'usuario' => 'user',
        'uuid' => 'ip',
        'ip' => 'ip',
        'direccion ip' => 'ip',
        'direcciones ip' => 'ip',
        'numero de serie' => 'serial',
        'tipo' => 'type',
        'sistema operativo - nombre' => 'os',
        'sistema operativo' => 'os',
        'ubicacion' => 'site',
    ];

    /** Serial values GLPI users type when there is none. */
    private const EMPTY_SERIALS = ['s/n', 'sn', 'n/a', 'na', 'sin serie', '-', '0'];

    private int $nextInventoryNumber = 0;

    /** @var Collection<int, Network> */
    private Collection $networks;

    /** @var list<string> */
    private array $networksCreated = [];

    public function preview(string $path, int $networkPrefix = 24): GlpiImportReport
    {
        return $this->run($path, $networkPrefix, dryRun: true);
    }

    public function import(string $path, int $networkPrefix = 24): GlpiImportReport
    {
        return $this->run($path, $networkPrefix, dryRun: false);
    }

    private function run(string $path, int $networkPrefix, bool $dryRun): GlpiImportReport
    {
        if ($networkPrefix < 16 || $networkPrefix > 30) {
            throw new InvalidArgumentException('La máscara para redes nuevas debe estar entre /16 y /30.');
        }

        $records = $this->parse($path);
        $nameCounts = array_count_values(array_map(fn (array $r) => Str::lower($r['name']), $records));

        $this->networks = Network::all();
        $this->networksCreated = [];
        $this->nextInventoryNumber = $this->highestInventoryNumber() + 1;
        $rows = [];

        DB::beginTransaction();

        try {
            foreach ($records as $record) {
                $row = $this->importRecord($record, $networkPrefix);

                if (($nameCounts[Str::lower($record['name'])] ?? 0) > 1) {
                    $row['warnings'][] = "El nombre \"{$record['name']}\" se repite en el archivo; revisa en GLPI.";
                }

                $rows[] = $row;
            }
        } catch (Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        $dryRun ? DB::rollBack() : DB::commit();

        return new GlpiImportReport($rows, $this->networksCreated, $dryRun);
    }

    /**
     * @param  array{line: int, name: string, user: ?string, ip: ?string, serial: ?string, type: ?string, os: ?string, site: ?string}  $record
     * @return array{line: int, action: string, inventory_number: ?string, hostname: string, assigned_to: ?string, ip: ?string, warnings: list<string>}
     */
    private function importRecord(array $record, int $networkPrefix): array
    {
        $row = [
            'line' => $record['line'],
            'action' => GlpiImportReport::SKIP,
            'inventory_number' => null,
            'hostname' => $record['name'],
            'assigned_to' => $record['user'],
            'ip' => $record['ip'],
            'warnings' => [],
        ];

        if ($record['name'] === '') {
            $row['warnings'][] = 'Fila sin nombre.';

            return $row;
        }

        [$type, $typeKnown] = $this->mapType($record['type']);
        if (! $typeKnown) {
            $row['warnings'][] = "Tipo \"{$record['type']}\" desconocido; se registró como Otro.";
        }

        $equipment = $this->findExisting($record);

        if ($equipment === null) {
            $equipment = Equipment::query()->create([
                'inventory_number' => $this->nextInventoryNumber(),
                'type' => $type,
                'status' => EquipmentStatus::Active,
                'hostname' => $record['name'],
                'assigned_to' => $record['user'],
                'serial_number' => $record['serial'],
                'operating_system' => $record['os'],
                'site' => $record['site'],
            ]);
            $row['action'] = GlpiImportReport::CREATE;
        } else {
            if ($equipment->trashed()) {
                $equipment->restore();
                $row['warnings'][] = 'El equipo estaba eliminado y se restauró.';
            }

            // Only overwrite with values GLPI actually has; keep manual edits otherwise.
            $equipment->fill(array_filter([
                'type' => $typeKnown ? $type : null,
                'hostname' => $record['name'],
                'assigned_to' => $record['user'],
                'operating_system' => $record['os'],
                'site' => $record['site'],
            ], fn ($value) => filled($value)))->save();
            $row['action'] = GlpiImportReport::UPDATE;
        }

        $row['inventory_number'] = $equipment->inventory_number;

        if ($record['ip'] !== null) {
            $row['warnings'] = [...$row['warnings'], ...$this->linkIp($equipment, $record['ip'], $record['site'], $networkPrefix)];
        }

        return $row;
    }

    /** @return list<string> warnings */
    private function linkIp(Equipment $equipment, string $address, ?string $site, int $networkPrefix): array
    {
        if (! Subnet::isValidAddress($address)) {
            return ["\"{$address}\" no es una IP válida; no se asignó IP."];
        }

        $warnings = [];
        $network = $this->networkFor($address, $site, $networkPrefix);

        if (! $network->subnet()->isUsableHost($address)) {
            return ["{$address} es la dirección de red o broadcast de {$network->cidr}; no se asignó."];
        }

        $ip = IpAddress::query()->firstOrNew(['address' => $address], ['network_id' => $network->id]);

        if ($ip->exists && $ip->equipment_id !== null && $ip->equipment_id !== $equipment->id) {
            $owner = $ip->equipment?->inventory_number ?? "#{$ip->equipment_id}";

            return ["La IP {$address} ya está asignada a {$owner}; no se cambió."];
        }

        if ($ip->exists && $ip->status === IpStatus::Reserved) {
            return ["La IP {$address} está reservada ({$ip->description}); no se asignó."];
        }

        $ip->fill([
            'equipment_id' => $equipment->id,
            'hostname' => $equipment->hostname,
            'status' => IpStatus::Assigned,
        ])->save();

        // GLPI is the source of truth for the device's address: free the old one.
        $equipment->ipAddresses()->whereKeyNot($ip->id)->get()->each(function (IpAddress $old) use (&$warnings): void {
            $warnings[] = "Se liberó la IP anterior {$old->address}.";
            $old->release();
        });

        return $warnings;
    }

    private function networkFor(string $address, ?string $site, int $prefix): Network
    {
        $long = Subnet::toLong($address);
        $network = $this->networks->first(
            fn (Network $n) => $long >= $n->subnet()->networkLong && $long <= $n->subnet()->broadcastLong()
        );

        if ($network !== null) {
            return $network;
        }

        $subnet = new Subnet($address, $prefix);
        $network = Network::query()->create([
            'name' => $site ? "{$site} {$subnet->cidr()}" : "Importada {$subnet->cidr()}",
            'network_address' => $subnet->network(),
            'prefix' => $prefix,
            'location' => $site,
            'description' => 'Creada automáticamente al importar desde GLPI.',
        ]);
        $network->generateAddresses();

        $this->networks->push($network);
        $this->networksCreated[] = $subnet->cidr();

        return $network;
    }

    /** @param  array{name: string, serial: ?string}  $record */
    private function findExisting(array $record): ?Equipment
    {
        $query = Equipment::withTrashed();

        return $record['serial'] !== null
            ? $query->where('serial_number', $record['serial'])->first()
            : $query->whereNull('serial_number')->where('hostname', $record['name'])->first();
    }

    /** @return array{EquipmentType, bool} type and whether it was recognised */
    private function mapType(?string $glpiType): array
    {
        $type = Str::of((string) $glpiType)->ascii()->lower()->trim()->toString();

        $mapped = match (true) {
            $type === '' || in_array($type, ['pc', 'desktop', 'computadora', 'escritorio', 'cpu'], true) => EquipmentType::Desktop,
            str_contains($type, 'todo en uno') || str_contains($type, 'all in one') => EquipmentType::AllInOne,
            str_contains($type, 'laptop') || str_contains($type, 'portatil') || str_contains($type, 'notebook') => EquipmentType::Laptop,
            str_contains($type, 'servidor') || str_contains($type, 'server') => EquipmentType::Server,
            str_contains($type, 'impresora') || str_contains($type, 'printer') => EquipmentType::Printer,
            default => null,
        };

        return [$mapped ?? EquipmentType::Other, $mapped !== null];
    }

    private function highestInventoryNumber(): int
    {
        return (int) Equipment::withTrashed()
            ->where('inventory_number', 'like', 'CAP-%')
            ->pluck('inventory_number')
            ->map(fn (string $number) => preg_match('/^CAP-(\d+)$/', $number, $m) ? (int) $m[1] : 0)
            ->max();
    }

    private function nextInventoryNumber(): string
    {
        return sprintf('CAP-%05d', $this->nextInventoryNumber++);
    }

    /**
     * @return list<array{line: int, name: string, user: ?string, ip: ?string, serial: ?string, type: ?string, os: ?string, site: ?string}>
     */
    public function parse(string $path): array
    {
        $contents = @file_get_contents($path);

        if ($contents === false) {
            throw new InvalidArgumentException('No se pudo leer el archivo.');
        }

        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);

        // GLPI exports UTF-8, but a file re-saved in Excel is usually Windows-1252.
        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
        }

        $lines = preg_split('/\r\n|\n|\r/', trim($contents));
        $delimiter = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';

        $header = array_map(
            fn (?string $h) => Str::of((string) $h)->ascii()->lower()->squish()->toString(),
            str_getcsv($lines[0], $delimiter, '"', ''),
        );
        $columns = [];
        foreach ($header as $index => $name) {
            if (isset(self::HEADERS[$name]) && ! isset($columns[self::HEADERS[$name]])) {
                $columns[self::HEADERS[$name]] = $index;
            }
        }

        if (! isset($columns['name'])) {
            throw new InvalidArgumentException('El archivo no parece una exportación de GLPI: falta la columna "Nombre".');
        }

        $records = [];

        foreach (array_slice($lines, 1) as $offset => $line) {
            if (trim($line) === '') {
                continue;
            }

            $cells = str_getcsv($line, $delimiter, '"', '');
            $value = function (string $key) use ($cells, $columns): ?string {
                $cell = isset($columns[$key]) ? Str::squish($cells[$columns[$key]] ?? '') : '';

                return $cell === '' ? null : $cell;
            };

            $serial = $value('serial');

            $records[] = [
                'line' => $offset + 2,
                'name' => $value('name') ?? '',
                'user' => $value('user'),
                'ip' => $value('ip'),
                'serial' => $serial !== null && in_array(Str::lower($serial), self::EMPTY_SERIALS, true) ? null : $serial,
                'type' => $value('type'),
                'os' => $value('os'),
                'site' => $value('site'),
            ];
        }

        return $records;
    }
}
