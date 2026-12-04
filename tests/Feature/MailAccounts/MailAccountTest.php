<?php

namespace Tests\Feature\MailAccounts;

use App\Filament\Resources\MailAccounts\MailAccountResource;
use App\Filament\Resources\MailAccounts\Pages\CreateMailAccount;
use App\Filament\Resources\MailAccounts\Pages\ListMailAccounts;
use App\Filament\Resources\MailAccounts\Pages\ViewMailAccount;
use App\Filament\Resources\MailAccounts\RelationManagers\BackupsRelationManager;
use App\Filament\Widgets\MailboxesToBackUp;
use App\Models\MailAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MailAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_usage_percent_and_color(): void
    {
        $account = MailAccount::factory()->make(['quota_mb' => 10240, 'used_mb' => 9420]);
        $this->assertSame(92.0, $account->usagePercent());
        $this->assertSame('danger', $account->usageColor());
        $this->assertSame('9.2 GB de 10 GB', $account->usageLabel());

        $this->assertSame('warning', MailAccount::factory()->make(['quota_mb' => 1000, 'used_mb' => 800])->usageColor());
        $this->assertSame('success', MailAccount::factory()->make(['quota_mb' => 1000, 'used_mb' => 100])->usageColor());
        $this->assertSame('gray', MailAccount::factory()->make(['quota_mb' => null, 'used_mb' => 100])->usageColor());
    }

    public function test_shared_account_is_created_with_several_people_in_gb(): void
    {
        $this->actingAsRole('Técnico');

        Livewire::test(CreateMailAccount::class)
            ->fillForm([
                'address' => 'AuxiliarCompras@capdam.gob.mx',
                'display_name' => 'Auxiliar de Compras',
                'quota_mb' => 10,
                'used_mb' => 8.5,
                'holders' => [
                    ['name' => 'Laura Méndez'],
                    ['name' => 'Carlos Ruiz'],
                    ['name' => 'Patricia Gómez'],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $account = MailAccount::query()->sole();
        $this->assertSame('auxiliarcompras@capdam.gob.mx', $account->address);
        $this->assertSame(10240, $account->quota_mb);
        $this->assertSame(8704, $account->used_mb);
        $this->assertSame(85.0, $account->usagePercent());
        $this->assertNotNull($account->usage_checked_at);
        $this->assertTrue($account->isShared());
    }

    public function test_list_finds_accounts_by_person_and_filters_full_ones(): void
    {
        $this->actingAsRole('Consulta');
        $full = MailAccount::factory()->create(['quota_mb' => 1000, 'used_mb' => 950]);
        $full->holders()->createMany([['name' => 'Laura Méndez'], ['name' => 'Carlos Ruiz']]);
        $empty = MailAccount::factory()->create(['quota_mb' => 1000, 'used_mb' => 100]);
        $empty->holders()->create(['name' => 'Raúl Pineda']);

        Livewire::test(ListMailAccounts::class)
            ->assertCanSeeTableRecords([$full, $empty], inOrder: true) // fullest first
            ->searchTable('Carlos')
            ->assertCanSeeTableRecords([$full])
            ->assertCanNotSeeTableRecords([$empty])
            ->searchTable(null)
            ->filterTable('fullness', 'warning')
            ->assertCanSeeTableRecords([$full])
            ->assertCanNotSeeTableRecords([$empty])
            ->removeTableFilter('fullness')
            ->filterTable('shared')
            ->assertCanSeeTableRecords([$full])
            ->assertCanNotSeeTableRecords([$empty]);
    }

    public function test_update_usage_action(): void
    {
        $this->actingAsRole('Técnico');
        $account = MailAccount::factory()->create(['quota_mb' => 10240, 'used_mb' => 1024, 'usage_checked_at' => now()->subMonth()]);

        Livewire::test(ListMailAccounts::class)
            ->callTableAction('updateUsage', $account, ['used_mb' => 9.5, 'quota_mb' => 10])
            ->assertHasNoTableActionErrors();

        $account->refresh();
        $this->assertSame(9728, $account->used_mb);
        $this->assertTrue($account->usage_checked_at->isToday());
    }

    public function test_logging_a_backup_updates_usage_and_history(): void
    {
        $this->actingAsRole('Técnico');
        $account = MailAccount::factory()->create(['quota_mb' => 10240, 'used_mb' => 9728]);

        Livewire::test(ViewMailAccount::class, ['record' => $account->getRouteKey()])
            ->callAction('logBackup', ['used_after_mb' => 1, 'location' => 'NAS respaldos'])
            ->assertHasNoActionErrors();

        $account->refresh();
        $this->assertSame(1024, $account->used_mb);
        $this->assertTrue($account->last_backup_at->isToday());
        $backup = $account->backups()->sole();
        $this->assertSame(9728, $backup->used_before_mb);
        $this->assertSame(8704, $backup->freedMb());
        $this->assertSame(auth()->id(), $backup->user_id);

        Livewire::test(BackupsRelationManager::class, ['ownerRecord' => $account, 'pageClass' => ViewMailAccount::class])
            ->assertCanSeeTableRecords([$backup]);
    }

    public function test_consulta_can_view_but_not_change(): void
    {
        $this->actingAsRole('Consulta');
        $account = MailAccount::factory()->create();

        $this->get(MailAccountResource::getUrl('view', ['record' => $account]))->assertOk();
        $this->get(MailAccountResource::getUrl('create'))->assertForbidden();
        Livewire::test(ListMailAccounts::class)->assertTableActionHidden('updateUsage', $account);
    }

    public function test_dashboard_widget_and_badge_show_mailboxes_to_back_up(): void
    {
        $this->actingAsRole('Técnico');
        $this->assertFalse(MailboxesToBackUp::canView());

        $full = MailAccount::factory()->create(['quota_mb' => 1000, 'used_mb' => 910]);
        $ok = MailAccount::factory()->create(['quota_mb' => 1000, 'used_mb' => 100]);
        MailAccount::factory()->create(['quota_mb' => 1000, 'used_mb' => 990, 'is_active' => false]);

        $this->assertTrue(MailboxesToBackUp::canView());
        $this->assertSame('1', MailAccountResource::getNavigationBadge());
        $this->assertSame('danger', MailAccountResource::getNavigationBadgeColor());

        Livewire::test(MailboxesToBackUp::class)
            ->assertCanSeeTableRecords([$full])
            ->assertCanNotSeeTableRecords([$ok]);
    }
}
