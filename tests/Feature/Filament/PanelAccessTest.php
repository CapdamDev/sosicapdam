<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\NetworkCalculator;
use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Resources\Directorates\DirectorateResource;
use App\Filament\Resources\Equipment\EquipmentResource;
use App\Filament\Resources\IpAddresses\IpAddressResource;
use App\Filament\Resources\MailAccounts\MailAccountResource;
use App\Filament\Resources\Networks\NetworkResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Equipment;
use App\Models\Network;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Permissions;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_role_cannot_enter_the_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_admin_can_open_every_page(): void
    {
        $this->actingAsRole();
        $network = Network::factory()->create();
        $network->generateAddresses();
        $equipment = Equipment::factory()->create();
        $ticket = Ticket::factory()->create();

        $urls = [
            '/admin',
            TicketResource::getUrl(),
            TicketResource::getUrl('create'),
            TicketResource::getUrl('view', ['record' => $ticket]),
            TicketResource::getUrl('edit', ['record' => $ticket]),
            NetworkCalculator::getUrl(),
            DepartmentResource::getUrl(),
            DirectorateResource::getUrl(),
            MailAccountResource::getUrl(),
            EquipmentResource::getUrl(),
            EquipmentResource::getUrl('create'),
            EquipmentResource::getUrl('view', ['record' => $equipment]),
            EquipmentResource::getUrl('edit', ['record' => $equipment]),
            NetworkResource::getUrl(),
            NetworkResource::getUrl('create'),
            NetworkResource::getUrl('view', ['record' => $network]),
            NetworkResource::getUrl('edit', ['record' => $network]),
            IpAddressResource::getUrl(),
            IpAddressResource::getUrl('create'),
            UserResource::getUrl(),
            UserResource::getUrl('create'),
            RoleResource::getUrl(),
            RoleResource::getUrl('create'),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_read_only_role_can_view_but_not_create(): void
    {
        $this->actingAsRole('Consulta');

        $this->get(EquipmentResource::getUrl())->assertOk();
        $this->get(NetworkCalculator::getUrl())->assertOk();
        $this->get(EquipmentResource::getUrl('create'))->assertForbidden();
        $this->get(NetworkResource::getUrl('create'))->assertForbidden();
        $this->get(UserResource::getUrl())->assertForbidden();
    }

    public function test_technician_manages_inventory_but_not_users_or_roles(): void
    {
        $this->actingAsRole('Técnico');

        $this->get(EquipmentResource::getUrl('create'))->assertOk();
        $this->get(NetworkResource::getUrl('create'))->assertOk();
        $this->get(UserResource::getUrl())->assertForbidden();
        $this->get(RoleResource::getUrl())->assertForbidden();
    }

    public function test_admin_cannot_delete_self_or_touch_the_admin_role(): void
    {
        $admin = $this->actingAsRole();
        $other = User::factory()->create();
        $adminRole = Role::findByName(Permissions::SUPER_ADMIN_ROLE);

        $this->assertFalse($admin->can('delete', $admin));
        $this->assertTrue($admin->can('delete', $other));
        $this->assertFalse($admin->can('update', $adminRole));
        $this->assertFalse($admin->can('delete', $adminRole));
        $this->assertTrue($admin->can('update', Role::findByName('Técnico')));
    }

    public function test_seeder_is_idempotent_and_keeps_custom_grants(): void
    {
        $this->actingAsRole();
        $tecnico = Role::findByName('Consulta');
        $tecnico->givePermissionTo('equipment.create');

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertTrue($tecnico->fresh()->hasPermissionTo('equipment.create'));
        $this->assertSame(count(Permissions::all()), Role::findByName(Permissions::SUPER_ADMIN_ROLE)->permissions()->count());
    }
}
