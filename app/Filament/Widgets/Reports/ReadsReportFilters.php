<?php

namespace App\Filament\Widgets\Reports;

use App\Support\Reports\TicketReport;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/** Shared by the reports widgets: only shown on the reports page, same permission. */
trait ReadsReportFilters
{
    use InteractsWithPageFilters;

    public static function isDiscovered(): bool
    {
        return false;
    }

    public static function canView(): bool
    {
        return auth()->user()?->can('tickets.reports') ?? false;
    }

    protected function report(): TicketReport
    {
        return TicketReport::fromFilters($this->pageFilters);
    }
}
