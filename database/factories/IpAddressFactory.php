<?php

namespace Database\Factories;

use App\Enums\IpStatus;
use App\Models\IpAddress;
use App\Models\Network;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<IpAddress> */
class IpAddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'network_id' => Network::factory(),
            // Valid for the default NetworkFactory /24; override 'address' for other networks.
            'address' => fn (array $attributes) => preg_replace(
                '/\.0$/',
                '.'.fake()->unique()->numberBetween(2, 254),
                Network::find($attributes['network_id'])->network_address,
            ),
            'status' => IpStatus::Available,
        ];
    }
}
