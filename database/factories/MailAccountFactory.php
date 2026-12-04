<?php

namespace Database\Factories;

use App\Models\MailAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MailAccount> */
class MailAccountFactory extends Factory
{
    public function definition(): array
    {
        $quota = fake()->randomElement([1024, 5120, 10240]);

        return [
            'address' => fake()->unique()->userName().'@capdam.test',
            'provider' => 'Hostinger',
            'quota_mb' => $quota,
            'used_mb' => (int) ($quota * fake()->randomFloat(2, 0.05, 0.99)),
            'is_active' => true,
        ];
    }
}
