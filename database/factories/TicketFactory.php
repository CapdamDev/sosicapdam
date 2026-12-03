<?php

namespace Database\Factories;

use App\Enums\TicketTopic;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Ticket> */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        $topic = fake()->randomElement(TicketTopic::cases());

        return [
            'topic' => $topic,
            'category' => $topic->category(),
            'requester_first_name' => fake()->firstName(),
            'requester_last_name' => fake()->lastName(),
            'requester_phone' => (string) fake()->numberBetween(100, 999),
            'equipment_reference' => 'PC de recepción',
            'directorate_name' => 'Dirección Comercial',
            'area_name' => 'Atención a usuarios',
            'description' => fake()->sentence(12),
        ];
    }
}
