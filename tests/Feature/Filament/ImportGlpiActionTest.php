<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Models\Equipment;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ImportGlpiActionTest extends TestCase
{
    use RefreshDatabase;

    private function csv(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'glpi_inventory.csv',
            file_get_contents(base_path('tests/Fixtures/glpi_inventory.csv')),
        );
    }

    public function test_uploads_previews_and_imports(): void
    {
        Storage::fake('local');
        $this->actingAsRole('Técnico');

        Livewire::test(ListEquipment::class)
            ->mountAction('importGlpi')
            ->fillForm(['file' => $this->csv(), 'prefix' => 24])
            ->assertMountedActionModalSee(['6 nuevos', 'PC-REPETIDA', 'CAP-00006'])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified('Importación terminada');

        $this->assertSame(6, Equipment::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('imports'), 'Uploaded file is deleted after import');
    }

    public function test_read_only_users_do_not_get_the_button(): void
    {
        $this->actingAsRole('Consulta');

        Livewire::test(ListEquipment::class)->assertActionHidden(TestAction::make('importGlpi'));
    }
}
