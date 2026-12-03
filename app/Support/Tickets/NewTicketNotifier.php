<?php

namespace App\Support\Tickets;

use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/** Sends a bell notification in the admin panel to everyone who can attend tickets. */
class NewTicketNotifier
{
    public function notify(Ticket $ticket): void
    {
        $recipients = User::permission('tickets.update')->get();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::make()
            ->title("Nuevo ticket {$ticket->folio}")
            ->body("{$ticket->category->getLabel()} · {$ticket->topic->getLabel()} — {$ticket->requester_name} (".collect([$ticket->area, $ticket->directorate_label])->filter()->implode(' · ').')')
            ->icon($ticket->category->getIcon())
            ->iconColor('danger')
            ->actions([
                Action::make('open')
                    ->label('Abrir')
                    ->url(TicketResource::getUrl('view', ['record' => $ticket], panel: 'admin'))
                    ->markAsRead(),
            ])
            ->sendToDatabase($recipients);
    }
}
