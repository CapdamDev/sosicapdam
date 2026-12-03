<?php

namespace Tests\Feature\Filament;

use App\Enums\IpStatus;
use App\Filament\Pages\NetworkCalculator;
use App\Filament\Resources\Networks\Pages\CreateNetwork;
use App\Filament\Resources\Networks\Pages\ViewNetwork;
use App\Filament\Resources\Networks\RelationManagers\IpAddressesRelationManager;
use App\Models\Equipment;
use App\Models\Network;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NetworkResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsRole();
    }

    public function test_creating_a_network_generates_its_addresses(): void
    {
        Livewire::test(CreateNetwork::class)
            ->fillForm([
                'name' => 'Sucursal',
                'network_address' => '192.168.77.40', // host IP: must normalise to .32/27
                'prefix' => 27,
                'gateway' => '192.168.77.33',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $network = Network::query()->sole();
        $this->assertSame('192.168.77.32', $network->network_address);
        $this->assertSame(30, $network->ipAddresses()->count());
    }

    public function test_rejects_gateway_outside_the_segment(): void
    {
        Livewire::test(CreateNetwork::class)
            ->fillForm([
                'name' => 'Sucursal',
                'network_address' => '192.168.77.0',
                'prefix' => 24,
                'gateway' => '192.168.78.1',
            ])
            ->call('create')
            ->assertHasFormErrors(['gateway']);
    }

    public function test_rejects_overlapping_segments(): void
    {
        Network::factory()->create(['network_address' => '10.20.0.0', 'prefix' => 16, 'gateway' => null]);

        Livewire::test(CreateNetwork::class)
            ->fillForm([
                'name' => 'Traslape',
                'network_address' => '10.20.5.0',
                'prefix' => 24,
            ])
            ->call('create')
            ->assertHasFormErrors(['network_address']);
    }

    public function test_assign_and_release_from_the_network_page(): void
    {
        $network = Network::factory()->create(['network_address' => '192.168.90.0', 'prefix' => 29, 'gateway' => '192.168.90.1']);
        $network->generateAddresses();
        $ip = $network->ipAddresses()->where('address', '192.168.90.2')->first();
        $equipment = Equipment::factory()->create(['hostname' => 'CAP-PC0001']);

        $component = Livewire::test(IpAddressesRelationManager::class, [
            'ownerRecord' => $network,
            'pageClass' => ViewNetwork::class,
        ]);

        $component->callTableAction('assign', $ip, ['equipment_id' => $equipment->id, 'hostname' => 'CAP-PC0001']);
        $ip->refresh();
        $this->assertSame(IpStatus::Assigned, $ip->status);
        $this->assertTrue($ip->equipment->is($equipment));

        $component->callTableAction('release', $ip);
        $this->assertSame(IpStatus::Available, $ip->fresh()->status);
    }

    public function test_calculator_shows_results_and_lookup(): void
    {
        $network = Network::factory()->create(['name' => 'Oficinas', 'network_address' => '192.168.10.0', 'prefix' => 24, 'gateway' => '192.168.10.1']);
        $network->generateAddresses();

        Livewire::test(NetworkCalculator::class)
            ->fillForm(['cidr' => '192.168.10.130/25', 'split_prefix' => 27, 'hosts_needed' => 50, 'check_ip' => '192.168.10.1'])
            ->assertSee('192.168.10.128/25')
            ->assertSee('255.255.255.128')
            ->assertSee('192.168.10.224/27')
            ->assertSee('/26')
            ->assertSee('Oficinas')
            ->assertSee('Reservada');
    }

    public function test_calculator_reports_invalid_input(): void
    {
        Livewire::test(NetworkCalculator::class)
            ->fillForm(['cidr' => '300.1.1.1/24'])
            ->assertSee('Entrada no válida');
    }
}
