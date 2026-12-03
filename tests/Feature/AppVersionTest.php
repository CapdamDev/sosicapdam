<?php

namespace Tests\Feature;

use App\Filament\Pages\Changelog;
use App\Support\AppVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_changelog_is_well_formed_and_newest_first(): void
    {
        $releases = AppVersion::releases();

        $this->assertNotEmpty($releases);
        $versions = array_column($releases, 'version');
        $sorted = $versions;
        usort($sorted, fn ($a, $b) => version_compare($b, $a));
        $this->assertSame($sorted, $versions, 'CHANGELOG.md entries must go from newest to oldest');
        $this->assertSame(count($versions), count(array_unique($versions)));
        $this->assertSame($versions[0], AppVersion::current());
    }

    public function test_parse_reads_version_date_and_notes(): void
    {
        $releases = AppVersion::parse("# Historial\n\n## [2.0.0] - 2027-01-10\n\n- Nuevo\n\n## [1.9.1] - 2026-12-20\n\n- Arreglo\n");

        $this->assertSame([
            ['version' => '2.0.0', 'date' => '2027-01-10', 'notes' => '- Nuevo'],
            ['version' => '1.9.1', 'date' => '2026-12-20', 'notes' => '- Arreglo'],
        ], $releases);
    }

    public function test_label_includes_build_commit_when_known(): void
    {
        config(['app.commit' => 'abc1234']);
        $this->assertSame('v'.AppVersion::current().' · abc1234', AppVersion::label());

        config(['app.commit' => null]);
        $this->assertSame('v'.AppVersion::current(), AppVersion::label());
    }

    public function test_version_is_shown_on_public_pages(): void
    {
        $this->get('/')->assertOk()->assertSee('v'.AppVersion::current());
    }

    // One panel per test: Filament keeps the first panel it boots for the whole test.
    public function test_version_is_shown_in_the_panel(): void
    {
        $label = 'v'.AppVersion::current();

        $this->actingAsRole('Consulta');
        $this->get('/admin')->assertOk()->assertSee($label);
        $this->get(Changelog::getUrl())->assertOk()->assertSee('Versión '.AppVersion::current());
    }
}
