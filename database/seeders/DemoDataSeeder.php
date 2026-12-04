<?php

namespace Database\Seeders;

use App\Enums\IpStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\TicketTopic;
use App\Models\Department;
use App\Models\Directorate;
use App\Models\Equipment;
use App\Models\MailAccount;
use App\Models\Network;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/** Sample data for local development only. */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Network::query()->exists()) {
            return;
        }

        $tecnico = User::query()->firstOrCreate(
            ['username' => 'tecnico'],
            ['name' => 'Técnico de soporte', 'password' => 'password'],
        );
        $tecnico->assignRole('Técnico');

        $consulta = User::query()->firstOrCreate(
            ['username' => 'consulta'],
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

        $this->seedTicketHistory($tecnico, $departments);
        $this->seedMailAccounts($departments, $tecnico);
    }

    /** Sample mail accounts: shared ones, a nearly full one, one with backup history. */
    private function seedMailAccounts(Collection $departments, User $tecnico): void
    {
        $accounts = [
            ['auxiliarcompras@capdam.test', 'Auxiliar de Compras', 10240, 9420, ['Laura Méndez', 'Carlos Ruiz', 'Patricia Gómez']],
            ['facturacion@capdam.test', 'Facturación', 10240, 8350, ['Jorge Salas', 'Ana Torres']],
            ['sistemas@capdam.test', 'Sistemas', 10240, 2100, ['Técnico de soporte']],
            ['juridico@capdam.test', null, 1024, 990, ['Lic. Marta Ochoa']],
            ['comunicacion@capdam.test', 'Comunicación Social', 5120, null, ['Raúl Pineda']],
        ];

        foreach ($accounts as [$address, $name, $quota, $used, $holders]) {
            $department = $departments->random();
            $account = MailAccount::query()->create([
                'address' => $address, 'display_name' => $name, 'department_id' => $department->id,
                'quota_mb' => $quota, 'used_mb' => $used,
            ]);

            foreach ($holders as $holder) {
                $account->holders()->create(['name' => $holder, 'department_id' => $department->id]);
            }
        }

        MailAccount::query()->where('address', 'sistemas@capdam.test')->sole()->backups()->create([
            'user_id' => $tecnico->id, 'performed_at' => now()->subMonths(2), 'used_before_mb' => 9800, 'used_after_mb' => 1500,
            'location' => 'NAS \\respaldos\\correo\\sistemas', 'notes' => 'Exportado con Thunderbird (dato de ejemplo).',
        ]);
    }

    /**
     * About four months of resolved tickets so the reports page has data:
     * office hours, two technicians, a few PCs that fail repeatedly.
     */
    private function seedTicketHistory(User $tecnico, Collection $departments): void
    {
        $segundo = User::query()->firstOrCreate(
            ['username' => 'tecnico2'],
            ['name' => 'Segundo técnico', 'password' => 'password'],
        );
        $segundo->assignRole('Técnico');

        $technicians = [$tecnico, $tecnico, $segundo];
        $problemPcs = Equipment::query()->inRandomOrder()->limit(4)->get();
        $topics = [TicketTopic::NoInternet, TicketTopic::NoInternet, TicketTopic::Printer, TicketTopic::Password, TicketTopic::Password,
            TicketTopic::Hardware, TicketTopic::EmpressSystem, TicketTopic::Aguacom, TicketTopic::Access, TicketTopic::Email, TicketTopic::Installation];
        $priorities = [TicketPriority::Low, TicketPriority::Medium, TicketPriority::Medium, TicketPriority::High, TicketPriority::Urgent, null];

        for ($day = now()->subMonths(4)->startOfDay(); $day->lessThan(today()); $day = $day->addDay()) {
            if ($day->isWeekend()) {
                continue;
            }

            foreach (range(1, random_int(0, 5)) as $ignored) {
                $created = $day->copy()->setTime(random_int(8, 16), random_int(0, 59));
                $priority = fake()->randomElement($priorities);
                $department = $departments->random();
                $tech = fake()->randomElement($technicians);
                $taken = $created->copy()->addMinutes(random_int(3, 180));
                $resolved = $taken->copy()->addMinutes(match ($priority) {
                    TicketPriority::Urgent => random_int(20, 300),
                    TicketPriority::High => random_int(30, 600),
                    TicketPriority::Low => random_int(60, 5000),
                    default => random_int(30, 1800),
                });

                $ticket = Ticket::factory()->make([
                    'topic' => fake()->randomElement($topics),
                    'priority' => $priority,
                    'department_id' => $department->id,
                    'directorate_name' => null,
                    'area_name' => null,
                    'equipment_reference' => 'demo',
                ]);
                $ticket->forceFill([
                    'equipment_id' => random_int(1, 5) === 1 ? $problemPcs->random()->id : null,
                    'assigned_to' => $tech->id,
                    'status' => TicketStatus::Resolved,
                    'resolution' => 'Atendido (dato de ejemplo).',
                    'created_at' => $created,
                    'updated_at' => $resolved,
                    'taken_at' => $taken,
                    'resolved_at' => $resolved,
                ])->save();
            }
        }
    }

    private function seedTickets(User $tecnico): void
    {
        Ticket::factory(6)->create();
        Ticket::factory()->create(['topic' => TicketTopic::Aguacom, 'priority' => TicketPriority::Urgent])->take($tecnico);
        Ticket::factory()->create(['topic' => TicketTopic::Password, 'priority' => TicketPriority::Low])
            ->resolve('Se restableció la contraseña y se pidió cambiarla al iniciar sesión.');
    }
}
