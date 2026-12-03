<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Department> */
class DepartmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'location' => fake()->randomElement(['Edificio central', 'Planta 1', 'Planta 2', 'Almacén']),
            'manager' => fake()->name(),
            'phone_extension' => (string) fake()->numberBetween(100, 999),
        ];
    }
}
