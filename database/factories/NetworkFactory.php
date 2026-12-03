<?php

namespace Database\Factories;

use App\Models\Network;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Network> */
class NetworkFactory extends Factory
{
    public function definition(): array
    {
        $third = fake()->unique()->numberBetween(0, 254);

        return [
            'name' => 'Red '.$third,
            'network_address' => "172.16.{$third}.0",
            'prefix' => 24,
            'gateway' => "172.16.{$third}.1",
            'dns_primary' => '8.8.8.8',
            'dns_secondary' => '1.1.1.1',
            'vlan_id' => null,
            'location' => null,
            'description' => null,
        ];
    }
}
