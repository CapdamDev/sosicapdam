<?php

namespace App\Providers\Filament;

use App\Filament\Public\Auth\PublicLogin;
use App\Filament\Public\Auth\PublicRegister;
use App\Filament\Public\Pages\FolioLookup;
use App\Filament\Public\Pages\MyTickets;
use App\Filament\Public\Pages\ReportIssue;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Public panel at the site root. Without login: the "report a problem" form
 * and the folio lookup. Optional reporter accounts (/register, /login) get
 * "Mis tickets" plus database notifications. Those accounts have no role,
 * so they can't enter the "admin" panel where technicians work.
 */
class PublicPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('public')
            ->path('')
            ->brandName('Soporte Sistemas CAPDAM')
            ->colors([
                'primary' => Color::Sky,
            ])
            ->login(PublicLogin::class)
            ->registration(PublicRegister::class)
            ->topNavigation()
            ->homeUrl(fn () => ReportIssue::url())
            ->pages([MyTickets::class])
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->routes(function (): void {
                Route::get('/', ReportIssue::class)->name('report');
                Route::get('/consultar', FolioLookup::class)->name('lookup');
            })
            ->authMiddleware([
                Authenticate::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ]);
    }
}
