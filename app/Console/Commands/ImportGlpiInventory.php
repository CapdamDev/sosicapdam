<?php

namespace App\Console\Commands;

use App\Support\Import\GlpiImportReport;
use App\Support\Import\GlpiInventoryImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;

#[Signature('inventory:import-glpi
    {file : Ruta al CSV exportado de GLPI}
    {--prefix=24 : Máscara para crear redes de IPs que no estén registradas}
    {--dry-run : Muestra qué pasaría sin guardar nada}')]
#[Description('Importa equipos desde una exportación CSV de GLPI')]
class ImportGlpiInventory extends Command
{
    public function handle(GlpiInventoryImporter $importer): int
    {
        $dryRun = (bool) $this->option('dry-run');

        try {
            $report = $dryRun
                ? $importer->preview($this->argument('file'), (int) $this->option('prefix'))
                : $importer->import($this->argument('file'), (int) $this->option('prefix'));
        } catch (InvalidArgumentException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['Línea', 'Acción', 'Inventario', 'Nombre', 'Responsable', 'IP', 'Avisos'],
            array_map(fn (array $row) => [
                $row['line'],
                $row['action'],
                $row['inventory_number'],
                $row['hostname'],
                $row['assigned_to'],
                $row['ip'],
                implode("\n", $row['warnings']),
            ], $report->rows),
        );

        $dryRun
            ? $this->components->warn('Simulación: no se guardó nada. '.$report->summary())
            : $this->components->info('Importación terminada: '.$report->summary());

        return $report->count(GlpiImportReport::SKIP) > 0 ? self::FAILURE : self::SUCCESS;
    }
}
