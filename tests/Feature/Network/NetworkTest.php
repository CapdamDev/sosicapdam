<?php

namespace Tests\Feature\Network;

use App\Enums\IpStatus;
use App\Models\Equipment;
use App\Models\IpAddress;
use App\Models\Network;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class NetworkTest extends TestCase
{
    use RefreshDatabase;

    private function network(string $address = '192.168.50.0', int $prefix = 28, ?string $gateway = '192.168.50.1'): Network
    {
        return Network::factory()->create([
            'network_address' => $address,
            'prefix' => $prefix,
            'gateway' => $gateway,
        ]);
    }

    public function test_host_address_is_normalised_to_network_address(): void
    {
        $network = $this->network('192.168.50.77', 24);

        $this->assertSame('192.168.50.0', $network->network_address);
        $this->assertSame('192.168.50.0/24', $network->cidr);
    }

    public function test_generates_usable_hosts_with_gateway_reserved(): void
    {
        $network = $this->network();

        $this->assertSame(14, $network->generateAddresses());
        $this->assertSame(0, $network->generateAddresses(), 'Second run must not duplicate rows');

        $gateway = $network->ipAddresses()->where('address', '192.168.50.1')->first();
        $this->assertSame(IpStatus::Reserved, $gateway->status);
        $this->assertSame(
            ['192.168.50.1', '192.168.50.14'],
            [$network->ipAddresses()->min('address'), $network->ipAddresses()->orderByDesc('address_long')->value('address')],
        );
    }

    public function test_refuses_to_generate_huge_networks(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->network('10.0.0.0', 16, null)->generateAddresses();
    }

    public function test_next_available_skips_gateway_and_used_addresses(): void
    {
        $network = $this->network();
        $this->assertSame('192.168.50.2', $network->nextAvailableAddress(), 'Works before generating rows');

        $network->generateAddresses();
        $network->ipAddresses()->where('address', '192.168.50.2')->first()->update(['status' => IpStatus::Assigned, 'hostname' => 'pc1']);
        $network->ipAddresses()->where('address', '192.168.50.3')->first()->update(['status' => IpStatus::Reserved]);

        $this->assertSame('192.168.50.4', $network->nextAvailableAddress());
    }

    public function test_next_available_is_null_when_full(): void
    {
        $network = $this->network('192.168.50.0', 30, null);
        $network->generateAddresses();
        $network->ipAddresses()->update(['status' => IpStatus::Assigned]);

        $this->assertNull($network->nextAvailableAddress());
    }

    public function test_usage_counts(): void
    {
        $network = $this->network();
        $network->generateAddresses();
        $network->ipAddresses()->whereIn('address', ['192.168.50.2', '192.168.50.3'])->update(['status' => IpStatus::Assigned]);

        $this->assertSame([
            'total' => 14,
            'assigned' => 2,
            'reserved' => 1,
            'available' => 11,
            'percent_used' => 21.4,
        ], $network->usage());
    }

    public function test_finds_network_containing_an_address(): void
    {
        $a = $this->network('192.168.50.0', 24);
        $this->network('10.1.0.0', 16, null);

        $this->assertTrue(Network::containing('192.168.50.200')->is($a));
        $this->assertNull(Network::containing('172.20.0.1'));
    }

    public function test_linking_equipment_marks_address_assigned_and_release_frees_it(): void
    {
        $network = $this->network();
        $ip = IpAddress::factory()->create(['network_id' => $network->id, 'address' => '192.168.50.9']);
        $this->assertSame(ip2long('192.168.50.9'), $ip->address_long);

        $ip->update(['equipment_id' => Equipment::factory()->create()->id]);
        $this->assertSame(IpStatus::Assigned, $ip->fresh()->status);

        $ip->release();
        $ip->refresh();
        $this->assertSame(IpStatus::Available, $ip->status);
        $this->assertNull($ip->equipment_id);
    }
}
