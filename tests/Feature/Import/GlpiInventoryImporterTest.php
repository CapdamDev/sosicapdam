<?php

namespace Tests\Feature\Import;

use App\Enums\EquipmentType;
use App\Enums\IpStatus;
use App\Models\Equipment;
use App\Models\IpAddress;
use App\Models\Network;
use App\Support\Import\GlpiImportReport;
use App\Support\Import\GlpiInventoryImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class GlpiInventoryImporterTest extends TestCase
{
    use RefreshDatabase;

    private string $fixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = base_path('tests/Fixtures/glpi_inventory.csv');
    }

    private function importer(): GlpiInventoryImporter
    {
        return app(GlpiInventoryImporter::class);
    }

    public function test_parses_glpi_export_with_bom_crlf_and_spanish_headers(): void
    {
        $records = $this->importer()->parse($this->fixture);

        $this->assertCount(6, $records);
        $this->assertSame([
            'line' => 2,
            'name' => 'PC-UNO',
            'user' => 'USUARIO UNO',
            'ip' => '10.50.1.10',
            'serial' => 'SER-001',
            'type' => 'PC',
            'os' => 'Windows 11 Pro',
            'site' => 'Sede Norte',
        ], $records[0]);
        $this->assertNull($records[2]['serial'], 'S/N means no serial');
        $this->assertNull($records[5]['ip']);
    }

    public function test_imports_equipment_ips_and_network(): void
    {
        $report = $this->importer()->import($this->fixture, 24);

        $this->assertSame(6, $report->count(GlpiImportReport::CREATE));
        $this->assertSame(['10.50.1.0/24'], $report->networksCreated);

        $this->assertSame(
            ['CAP-00001', 'CAP-00002', 'CAP-00003', 'CAP-00004', 'CAP-00005', 'CAP-00006'],
            Equipment::query()->orderBy('inventory_number')->pluck('inventory_number')->all(),
        );

        $aio = Equipment::query()->where('hostname', 'AIO-DOS')->sole();
        $this->assertSame(EquipmentType::AllInOne, $aio->type);
        $this->assertSame('Sede Norte', $aio->site);
        $this->assertSame('USUARIO DOS', $aio->assigned_to);
        $this->assertSame(['10.50.1.11'], $aio->ipAddresses()->pluck('address')->all());

        $network = Network::query()->sole();
        $this->assertSame('Sede Norte 10.50.1.0/24', $network->name);
        $this->assertSame(254, $network->ipAddresses()->count());
        $this->assertSame(5, $network->ipAddresses()->where('status', IpStatus::Assigned)->count());
    }

    public function test_reports_duplicate_names_and_unknown_types(): void
    {
        $report = $this->importer()->preview($this->fixture);
        $warnings = array_merge(...array_column($report->rows, 'warnings'));

        $this->assertContains('El nombre "PC-REPETIDA" se repite en el archivo; revisa en GLPI.', $warnings);
        $this->assertContains('Tipo "Tableta" desconocido; se registró como Otro.', $warnings);
    }

    public function test_preview_does_not_write_anything(): void
    {
        $report = $this->importer()->preview($this->fixture);

        $this->assertTrue($report->dryRun);
        $this->assertSame(6, $report->count(GlpiImportReport::CREATE));
        $this->assertSame(0, Equipment::query()->count());
        $this->assertSame(0, Network::query()->count());
        $this->assertSame(0, IpAddress::query()->count());
    }

    public function test_reimporting_updates_instead_of_duplicating(): void
    {
        $this->importer()->import($this->fixture);
        Equipment::query()->where('hostname', 'PC-UNO')->update(['brand' => 'Dell', 'assigned_to' => 'Otra persona']);

        $report = $this->importer()->import($this->fixture);

        $this->assertSame(0, $report->count(GlpiImportReport::CREATE));
        $this->assertSame(6, $report->count(GlpiImportReport::UPDATE));
        $this->assertSame(6, Equipment::query()->count());
        $this->assertSame([], $report->networksCreated);

        $pc = Equipment::query()->where('hostname', 'PC-UNO')->sole();
        $this->assertSame('USUARIO UNO', $pc->assigned_to, 'GLPI value wins');
        $this->assertSame('Dell', $pc->brand, 'Fields GLPI does not export are kept');
    }

    public function test_continues_numbering_after_existing_cap_numbers(): void
    {
        Equipment::factory()->create(['inventory_number' => 'CAP-00041']);

        $this->importer()->import($this->fixture);

        $this->assertTrue(Equipment::query()->where('inventory_number', 'CAP-00042')->exists());
    }

    public function test_does_not_steal_an_ip_assigned_to_other_equipment(): void
    {
        $network = Network::factory()->create(['network_address' => '10.50.1.0', 'prefix' => 24, 'gateway' => '10.50.1.1']);
        $network->generateAddresses();
        $owner = Equipment::factory()->create(['inventory_number' => 'CAP-00900']);
        IpAddress::query()->where('address', '10.50.1.10')->first()->update(['equipment_id' => $owner->id]);

        $report = $this->importer()->import($this->fixture);

        $this->assertContains('La IP 10.50.1.10 ya está asignada a CAP-00900; no se cambió.', $report->rows[0]['warnings']);
        $this->assertSame($owner->id, IpAddress::query()->where('address', '10.50.1.10')->value('equipment_id'));
        $this->assertSame([], $report->networksCreated, 'Existing network is reused');
    }

    public function test_rejects_files_that_are_not_glpi_exports(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, "foo,bar\n1,2\n");

        $this->expectException(InvalidArgumentException::class);

        try {
            $this->importer()->import($path);
        } finally {
            unlink($path);
        }
    }
}
