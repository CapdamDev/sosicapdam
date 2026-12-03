<?php

namespace Tests\Unit\Network;

use App\Support\Network\Subnet;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SubnetTest extends TestCase
{
    public function test_calculates_a_class_c_network(): void
    {
        $subnet = Subnet::parse('192.168.10.77/24');

        $this->assertSame([
            'cidr' => '192.168.10.0/24',
            'network' => '192.168.10.0',
            'mask' => '255.255.255.0',
            'wildcard' => '0.0.0.255',
            'prefix' => 24,
            'broadcast' => '192.168.10.255',
            'first_host' => '192.168.10.1',
            'last_host' => '192.168.10.254',
            'size' => 256,
            'usable_hosts' => 254,
            'class' => 'C',
            'scope' => 'Privada (RFC 1918)',
        ], $subnet->toArray());
    }

    /** @return array<string, array{string, string}> */
    public static function inputFormats(): array
    {
        return [
            'cidr' => ['10.0.5.9/22', '10.0.4.0/22'],
            'slash mask' => ['10.0.5.9/255.255.252.0', '10.0.4.0/22'],
            'space mask' => ['10.0.5.9 255.255.252.0', '10.0.4.0/22'],
            'bare address' => ['8.8.8.8', '8.8.8.8/32'],
        ];
    }

    #[DataProvider('inputFormats')]
    public function test_parses_supported_formats(string $input, string $expected): void
    {
        $this->assertSame($expected, Subnet::parse($input)->cidr());
    }

    public function test_point_to_point_and_host_routes(): void
    {
        $p2p = Subnet::parse('10.0.0.0/31');
        $this->assertSame(2, $p2p->usableHosts());
        $this->assertSame('10.0.0.0', $p2p->firstHost());
        $this->assertSame('10.0.0.1', $p2p->lastHost());

        $host = Subnet::parse('10.0.0.7/32');
        $this->assertSame(1, $host->usableHosts());
        $this->assertSame('10.0.0.7', $host->firstHost());
    }

    public function test_slash_zero_covers_everything(): void
    {
        $all = Subnet::parse('0.0.0.0/0');

        $this->assertSame('0.0.0.0', $all->mask());
        $this->assertSame('255.255.255.255', $all->broadcast());
        $this->assertSame(2 ** 32 - 2, $all->usableHosts());
    }

    public function test_contains_and_usable_host(): void
    {
        $subnet = Subnet::parse('192.168.1.0/24');

        $this->assertTrue($subnet->contains('192.168.1.0'));
        $this->assertFalse($subnet->isUsableHost('192.168.1.0'));
        $this->assertFalse($subnet->isUsableHost('192.168.1.255'));
        $this->assertTrue($subnet->isUsableHost('192.168.1.254'));
        $this->assertFalse($subnet->contains('192.168.2.1'));
    }

    public function test_overlap_detection(): void
    {
        $this->assertTrue(Subnet::parse('10.0.0.0/16')->overlaps(Subnet::parse('10.0.200.0/24')));
        $this->assertTrue(Subnet::parse('10.0.200.0/24')->overlaps(Subnet::parse('10.0.0.0/16')));
        $this->assertFalse(Subnet::parse('10.0.0.0/24')->overlaps(Subnet::parse('10.0.1.0/24')));
    }

    public function test_split_into_smaller_subnets(): void
    {
        $parts = Subnet::parse('192.168.0.0/24')->split(26);

        $this->assertSame(
            ['192.168.0.0/26', '192.168.0.64/26', '192.168.0.128/26', '192.168.0.192/26'],
            array_map(fn (Subnet $s) => $s->cidr(), $parts),
        );
    }

    public function test_split_respects_limit(): void
    {
        $this->assertCount(256, Subnet::parse('10.0.0.0/8')->split(24));
    }

    public function test_host_iteration(): void
    {
        $hosts = iterator_to_array(Subnet::parse('192.168.0.0/30')->hostLongs(), false);

        $this->assertSame(['192.168.0.1', '192.168.0.2'], array_map(Subnet::toAddress(...), $hosts));
    }

    public function test_public_scope_and_classes(): void
    {
        $this->assertFalse(Subnet::parse('8.8.8.0/24')->isPrivate());
        $this->assertSame('A', Subnet::parse('8.8.8.0/24')->addressClass());
        $this->assertSame('B', Subnet::parse('172.16.0.0/12')->addressClass());
        $this->assertTrue(Subnet::parse('172.31.4.0/24')->isPrivate());
        $this->assertFalse(Subnet::parse('172.32.0.0/24')->isPrivate());
    }

    /** @return array<string, array{string}> */
    public static function invalidInputs(): array
    {
        return [
            'bad octet' => ['192.168.1.300/24'],
            'prefix too large' => ['192.168.1.0/33'],
            'non contiguous mask' => ['192.168.1.0/255.0.255.0'],
            'garbage' => ['hola'],
        ];
    }

    #[DataProvider('invalidInputs')]
    public function test_rejects_invalid_input(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);

        Subnet::parse($input);
    }
}
