<?php

namespace App\Filament\Pages;

use App\Support\AppVersion;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/** Version history from CHANGELOG.md, open to every panel user. */
class Changelog extends Page
{
    protected static ?string $slug = 'novedades';

    protected static ?string $title = 'Novedades';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 100;

    protected static bool $shouldRegisterNavigation = false;

    public function getSubheading(): string|Htmlable|null
    {
        return 'Versión instalada: '.AppVersion::label();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components(array_map(
            fn (array $release, int $i) => Section::make('Versión '.$release['version'])
                ->description(CarbonImmutable::parse($release['date'])->locale('es')->translatedFormat('j \d\e F \d\e Y').($i === 0 ? ' · instalada' : ''))
                ->collapsible()
                ->collapsed($i > 2)
                ->components([
                    TextEntry::make("release_{$i}")->hiddenLabel()->state($release['notes'])->markdown(),
                ]),
            AppVersion::releases(),
            array_keys(AppVersion::releases()),
        ));
    }
}
