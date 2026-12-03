<?php

namespace Tests\Feature\Tickets;

use App\Filament\Resources\Equipment\EquipmentResource;
use App\Filament\Resources\Equipment\Pages\ViewEquipment;
use App\Filament\Resources\Equipment\RelationManagers\TicketsRelationManager;
use App\Filament\Resources\Tickets\Pages\ListTickets;
use App\Models\Equipment;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TicketHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_links_pc_by_responsable_when_the_typed_pc_is_unknown(): void
    {
        $pc = Equipment::factory()->create(['hostname' => 'DK-CXGX-24', 'assigned_to' => 'SANDRA DELGADO']);

        $ticket = Ticket::factory()->create([
            'requester_first_name' => 'Sandra',
            'requester_last_name' => 'Delgado',
            'equipment_reference' => 'la de mi escritorio',
        ]);

        $this->assertTrue($ticket->equipment->is($pc), 'Case-insensitive full-name match');
    }

    public function test_typed_pc_wins_over_responsable(): void
    {
        Equipment::factory()->create(['hostname' => 'PC-SANDRA', 'assigned_to' => 'SANDRA DELGADO']);
        $typed = Equipment::factory()->create(['hostname' => 'PC-PRESTADA', 'assigned_to' => 'OTRA PERSONA']);

        $ticket = Ticket::factory()->create([
            'requester_first_name' => 'Sandra',
            'requester_last_name' => 'Delgado',
            'equipment_reference' => 'PC-PRESTADA',
        ]);

        $this->assertTrue($ticket->equipment->is($typed));
    }

    public function test_ambiguous_responsable_links_nothing(): void
    {
        Equipment::factory()->count(2)->create(['assigned_to' => 'MIGUEL ANGEL OCHOA']);

        $ticket = Ticket::factory()->create([
            'requester_first_name' => 'Miguel Angel',
            'requester_last_name' => 'Ochoa',
            'equipment_reference' => 'mi PC',
        ]);

        $this->assertNull($ticket->equipment_id);
    }

    public function test_pc_page_shows_its_ticket_history(): void
    {
        $this->actingAsRole('Técnico');
        $pc = Equipment::factory()->create();
        $mine = Ticket::factory()->count(2)->create(['equipment_id' => $pc->id]);
        $other = Ticket::factory()->create();

        $this->get(EquipmentResource::getUrl('view', ['record' => $pc]))->assertOk(); // the history table itself loads lazily

        Livewire::test(TicketsRelationManager::class, ['ownerRecord' => $pc, 'pageClass' => ViewEquipment::class])
            ->assertCanSeeTableRecords($mine)
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_ticket_search_finds_tickets_of_pcs_by_responsable_and_pc_name(): void
    {
        $this->actingAsRole('Técnico');
        $pc = Equipment::factory()->create(['hostname' => 'DK-CLKV-09', 'inventory_number' => 'CAP-00011', 'assigned_to' => 'YENNIA']);
        // Reported by someone else on Yennia's PC (typed PC is linked).
        $onHerPc = Ticket::factory()->create(['requester_first_name' => 'Pedro', 'requester_last_name' => 'Ruiz', 'equipment_reference' => 'DK-CLKV-09']);
        $byName = Ticket::factory()->create(['requester_first_name' => 'Yennia', 'requester_last_name' => null, 'equipment_reference' => 'otra']);
        $unrelated = Ticket::factory()->create(['requester_first_name' => 'Luis', 'requester_last_name' => 'Paz', 'equipment_reference' => 'x']);

        Livewire::test(ListTickets::class, ['activeTab' => 'all'])
            ->searchTable('yennia')
            ->assertCanSeeTableRecords([$onHerPc, $byName])
            ->assertCanNotSeeTableRecords([$unrelated])
            ->searchTable('CAP-00011')
            ->assertCanSeeTableRecords([$onHerPc])
            ->assertCanNotSeeTableRecords([$unrelated]);
    }

    public function test_full_name_search_matches_first_and_last_name_together(): void
    {
        $this->actingAsRole('Técnico');
        $sandra = Ticket::factory()->create(['requester_first_name' => 'Sandra', 'requester_last_name' => 'Delgado']);
        $otherSandra = Ticket::factory()->create(['requester_first_name' => 'Sandra', 'requester_last_name' => 'López']);

        Livewire::test(ListTickets::class, ['activeTab' => 'all'])
            ->searchTable('Sandra Delgado')
            ->assertCanSeeTableRecords([$sandra])
            ->assertCanNotSeeTableRecords([$otherSandra]);
    }
}
