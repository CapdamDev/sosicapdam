<?php

namespace App\Support\Tickets;

use App\Enums\TicketStatus;
use App\Filament\Public\Pages\MyTickets;
use App\Models\Ticket;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

/** Tells a registered reporter that their ticket moved. */
class ReporterNotifier
{
    public function notify(Ticket $ticket): void
    {
        $reporter = $ticket->requester;

        if ($reporter === null) {
            return;
        }

        $status = $ticket->status;
        $technician = $ticket->assignee?->name;

        $body = match (true) {
            $status === TicketStatus::Resolved => 'Solución: '.Str::limit((string) $ticket->resolution, 200),
            $status === TicketStatus::InProgress && $technician !== null => "{$technician} está atendiendo tu reporte.",
            default => "Estado: {$status->getLabel()}",
        };

        Notification::make()
            ->title("Tu ticket {$ticket->folio}: {$status->getLabel()}")
            ->body($body)
            ->icon($status === TicketStatus::Resolved ? 'heroicon-o-check-circle' : 'heroicon-o-arrow-path')
            ->iconColor($status->getColor())
            ->actions([
                Action::make('open')
                    ->label('Ver mis tickets')
                    ->url(MyTickets::getUrl(panel: 'public'))
                    ->markAsRead(),
            ])
            ->sendToDatabase($reporter);
    }
}
