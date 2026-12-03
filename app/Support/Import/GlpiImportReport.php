<?php

namespace App\Support\Import;

/** Outcome of a GLPI import (or of its dry run). */
final class GlpiImportReport
{
    public const CREATE = 'Crear';

    public const UPDATE = 'Actualizar';

    public const SKIP = 'Omitir';

    /**
     * @param  list<array{line: int, action: string, inventory_number: ?string, hostname: string, assigned_to: ?string, ip: ?string, warnings: list<string>}>  $rows
     * @param  list<string>  $networksCreated  CIDRs of networks created for unregistered IPs
     */
    public function __construct(
        public readonly array $rows,
        public readonly array $networksCreated,
        public readonly bool $dryRun,
    ) {}

    public function count(string $action): int
    {
        return count(array_filter($this->rows, fn (array $row) => $row['action'] === $action));
    }

    public function warningCount(): int
    {
        return array_sum(array_map(fn (array $row) => count($row['warnings']), $this->rows));
    }

    public function summary(): string
    {
        $parts = [
            $this->count(self::CREATE).' nuevos',
            $this->count(self::UPDATE).' actualizados',
            $this->count(self::SKIP).' omitidos',
        ];

        if ($this->networksCreated) {
            $parts[] = 'redes creadas: '.implode(', ', $this->networksCreated);
        }

        return implode(' · ', $parts);
    }
}
