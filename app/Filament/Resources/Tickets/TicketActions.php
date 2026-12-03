<?php

namespace App\Filament\Resources\Tickets;

use App\Enums\TicketPriority;
use App\Models\Ticket;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;

/** Quick actions shared by the ticket list and the ticket view page. */
class TicketActions
{
    public static function classify(): Action
    {
        return Action::make('classify')
            ->label(fn (Ticket $record) => $record->priority ? 'Cambiar urgencia' : 'Clasificar')
            ->icon('heroicon-o-flag')
            ->color('warning')
            ->authorize(fn (Ticket $record) => auth()->user()->can('update', $record))
            ->visible(fn (Ticket $record) => $record->status->isOpen())
            ->fillForm(fn (Ticket $record) => ['priority' => $record->priority])
            ->schema([
                ToggleButtons::make('priority')
                    ->label('Urgencia')
                    ->options(TicketPriority::class)
                    ->required(),
            ])
            ->action(function (Ticket $record, array $data): void {
                $record->update(['priority' => $data['priority']]);

                Notification::make()->success()->title("{$record->folio}: urgencia {$record->priority->getLabel()}")->send();
            });
    }

    public static function take(): Action
    {
        return Action::make('take')
            ->label('Tomar')
            ->icon('heroicon-o-hand-raised')
            ->color('primary')
            ->authorize(fn (Ticket $record) => auth()->user()->can('update', $record))
            ->visible(fn (Ticket $record) => $record->status->isOpen() && $record->assigned_to !== auth()->id())
            ->requiresConfirmation(fn (Ticket $record) => $record->assigned_to !== null)
            ->modalDescription(fn (Ticket $record) => $record->assignee ? "Está asignado a {$record->assignee->name}. ¿Tomarlo tú?" : null)
            ->action(function (Ticket $record): void {
                $record->take(auth()->user());

                Notification::make()->success()->title("Tomaste {$record->folio}")->send();
            });
    }

    public static function resolve(): Action
    {
        return Action::make('resolve')
            ->label('Resolver')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->authorize(fn (Ticket $record) => auth()->user()->can('update', $record))
            ->visible(fn (Ticket $record) => $record->status->isOpen())
            ->modalHeading(fn (Ticket $record) => "Resolver {$record->folio}")
            ->schema([
                Textarea::make('resolution')
                    ->label('¿Qué se hizo?')
                    ->required()
                    ->rows(4),
            ])
            ->action(function (Ticket $record, array $data): void {
                if ($record->assigned_to === null) {
                    $record->assigned_to = auth()->id();
                }
                $record->resolve($data['resolution']);

                Notification::make()->success()->title("{$record->folio} resuelto")->send();
            });
    }
}
