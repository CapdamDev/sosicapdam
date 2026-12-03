<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@capdam.local'],
            ['name' => 'Administrador', 'password' => 'password'],
        );
        $admin->assignRole(Permissions::SUPER_ADMIN_ROLE);

        if (app()->isLocal()) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
