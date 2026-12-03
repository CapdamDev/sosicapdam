<?php

namespace Database\Factories;

use App\Enums\EquipmentStatus;
use App\Enums\EquipmentType;
use App\Models\Department;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Equipment> */
class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement([EquipmentType::Desktop, EquipmentType::Desktop, EquipmentType::Laptop, EquipmentType::AllInOne, EquipmentType::Printer]);
        $number = fake()->unique()->numberBetween(1, 99999);
        $purchased = fake()->dateTimeBetween('-6 years', '-1 month');

        return [
            'inventory_number' => sprintf('DEMO-%05d', $number),
            'type' => $type,
            'status' => fake()->randomElement([EquipmentStatus::Active, EquipmentStatus::Active, EquipmentStatus::Active, EquipmentStatus::InRepair, EquipmentStatus::InStorage]),
            'brand' => fake()->randomElement(['Dell', 'HP', 'Lenovo', 'Acer']),
            'model' => strtoupper(fake()->bothify('??-####')),
            'serial_number' => strtoupper(fake()->unique()->bothify('SN########')),
            'hostname' => sprintf('CAP-PC%04d', $number),
            'mac_address' => strtoupper(implode(':', str_split(fake()->unique()->regexify('[0-9a-f]{12}'), 2))),
            'processor' => fake()->randomElement(['Intel Core i5-10400', 'Intel Core i7-12700', 'AMD Ryzen 5 5600G', 'Intel Core i3-10100']),
            'ram_gb' => fake()->randomElement([8, 16, 32]),
            'storage' => fake()->randomElement(['SSD 256 GB', 'SSD 512 GB', 'HDD 1 TB']),
            'operating_system' => fake()->randomElement(['Windows 11 Pro', 'Windows 10 Pro', 'Ubuntu 24.04']),
            'department_id' => Department::factory(),
            'site' => 'CAPDAM Península',
            'assigned_to' => fake()->name(),
            'purchase_date' => $purchased,
            'warranty_expires_at' => (clone $purchased)->modify('+3 years'),
            'notes' => null,
        ];
    }
}
