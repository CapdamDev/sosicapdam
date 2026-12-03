<?php

namespace Database\Seeders;

use App\Enums\IpStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketTopic;
use App\Models\Department;
use App\Models\Directorate;
use App\Models\Equipment;
use App\Models\Network;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Sample data for local development only. */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Network::query()->exists()) {
            return;
        }

        $tecnico = User::query()->firstOrCreate(
            ['email' => 'tecnico@capdam.local'],
            ['name' => 'Técnico de soporte', 'password' => 'password'],
        );
        $tecnico->assignRole('Técnico');

        $consulta = User::query()->firstOrCreate(
            ['email' => 'consulta@capdam.local'],
            ['name' => 'Usuario de consulta', 'password' => 'password'],
        );
        $consulta->assignRole('Consulta');

        // Sample structure only: the real Direcciones are captured in the panel.
        $structure = [
            'Dirección General' => ['Jurídico', 'Comunicación Social'],
            'Dirección de Administración y Finanzas' => ['Sistemas', 'Contabilidad', 'Recursos Humanos'],
            'Dirección Comercial' => ['Atención a Usuarios', 'Facturación'],
            'Dirección de Operación' => ['Mantenimiento', 'Potabilización'],
        ];
        $departments = collect();

        foreach ($structure as $directorateName => $departmentNames) {
            $directorate = Directorate::query()->create(['name' => $directorateName]);

            foreach ($departmentNames as $name) {
                $departments->push(Department::factory()->create(['name' => $name, 'directorate_id' => $directorate->id]));
            }
        }

        $oficinas = Network::factory()->create([
            'name' => 'Oficinas centrales',
            'network_address' => '192.168.10.0',
            'prefix' => 24,
            'gateway' => '192.168.10.1',
            'vlan_id' => 10,
        ]);
        Network::factory()->create([
            'name' => 'Servidores',
            'network_address' => '10.10.0.0',
            'prefix' => 27,
            'gateway' => '10.10.0.1',
            'vlan_id' => 20,
        ]);

        $oficinas->generateAddresses();

        $freeIps = $oficinas->ipAddresses()
            ->where('status', IpStatus::Available)
            ->orderBy('address_long')
            ->limit(25)
            ->get();

        $this->seedTickets($tecnico);

        Equipment::factory(40)
            ->recycle($departments)
            ->create()
            ->take(25)
            ->each(function (Equipment $equipment, int $i) use ($freeIps): void {
                $freeIps[$i]->update([
                    'equipment_id' => $equipment->id,
                    'hostname' => $equipment->hostname,
                ]);
            });
    }

    private function seedTickets(User $tecnico): void
    {
        Ticket::factory(6)->create();
        Ticket::factory()->create(['topic' => TicketTopic::Aguacom, 'priority' => TicketPriority::Urgent])->take($tecnico);
        Ticket::factory()->create(['topic' => TicketTopic::Password, 'priority' => TicketPriority::Low])
            ->resolve('Se restableció la contraseña y se pidió cambiarla al iniciar sesión.');
    }
}
