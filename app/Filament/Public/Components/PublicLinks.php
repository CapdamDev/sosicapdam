<?php

namespace App\Filament\Public\Components;

use App\Filament\Public\Pages\FolioLookup;
use App\Filament\Public\Pages\MyTickets;
use App\Filament\Public\Pages\ReportIssue;
use App\Support\AppVersion;
use Filament\Facades\Filament;
use Filament\Schemas\Components\Text;
use Illuminate\Support\HtmlString;

/** Footer links shared by the public simple pages (report, folio lookup). */
class PublicLinks
{
    /** @param  list<string>  $except  page keys to omit: report, lookup */
    public static function make(array $except = []): Text
    {
        return Text::make(function () use ($except): HtmlString {
            $panel = Filament::getPanel('public');
            $links = [];

            if (! in_array('report', $except, true)) {
                $links[] = self::link(ReportIssue::url(), 'Reportar un problema');
            }

            if (! in_array('lookup', $except, true)) {
                $links[] = self::link(FolioLookup::url(), 'Consultar un folio');
            }

            if (auth()->check()) {
                $links[] = self::link(MyTickets::getUrl(panel: 'public'), 'Mis tickets ('.e(auth()->user()->name).')');
            } else {
                $links[] = self::link($panel->getLoginUrl(), 'Iniciar sesión');
                $links[] = self::link($panel->getRegistrationUrl(), 'Crear cuenta');
            }

            $links[] = self::link(url('/admin'), 'Personal de Sistemas');

            return new HtmlString('<div style="text-align:center;line-height:2">'.implode(' &middot; ', $links)
                .'<div style="font-size:0.75rem;opacity:0.6">Soporte Sistemas CAPDAM '.e(AppVersion::label()).'</div></div>');
        });
    }

    private static function link(string $url, string $label): string
    {
        return '<a href="'.e($url).'" style="text-decoration:underline">'.$label.'</a>';
    }
}
