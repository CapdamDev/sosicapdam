<?php

namespace Tests\Feature\Network;

use App\Enums\IpStatus;
use App\Models\Network;
use App\Support\Network\NetworkScanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class NetworkScannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_undocumented_hosts_and_silent_assignments(): void
    {
        $network = Network::factory()->create(['network_address' => '10.9.9.0', 'prefix' => 29, 'gateway' => '10.9.9.1']);
        $network->generateAddresses();
        $network->ipAddresses()->where('address', '10.9.9.2')->update(['status' => IpStatus::Assigned]);
        $network->ipAddresses()->where('address', '10.9.9.3')->update(['status' => IpStatus::Assigned]);

        // .1 gateway answers, .2 assigned answers, .3 assigned is silent, .5 is free but answers.
        $answering = ['10.9.9.1', '10.9.9.2', '10.9.9.5'];
        Process::fake(fn ($process) => Process::result(
            exitCode: in_array(last($process->command), $answering, true) ? 0 : 1,
        ));

        $result = app(NetworkScanner::class)->scan($network);

        $this->assertSame(6, $result['scanned']);
        $this->assertSame($answering, $result['alive']);
        $this->assertSame(['10.9.9.5'], $result['undocumented']);
        $this->assertSame(['10.9.9.3'], $result['silent_assigned']);
        $this->assertTrue($network->ipAddresses()->where('address', '10.9.9.5')->value('last_ping_ok'));
        $this->assertNotNull($network->ipAddresses()->where('address', '10.9.9.5')->value('last_seen_at'));
    }
}
