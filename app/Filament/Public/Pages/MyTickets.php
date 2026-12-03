<?php

namespace App\Filament\Public\Pages;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use BackedEnum;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use DanHarrin\LivewireRateLimiting\WithRateLimiting;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Signed-in reporters see the tickets they submitted while signed in, live.
 * Scoped by requester_user_id: never shows anybody else's tickets.
 */
class MyTickets extends Page implements HasTable
{
    use InteractsWithTable;
    use WithRateLimiting;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $navigationLabel = 'Mis tickets';

    protected static ?string $title = 'Mis tickets';

    protected static ?string $slug = 'mis-tickets';

    protected static ?int $navigationSort = 1;

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public const CLAIM_RATE_LIMIT = 10;

    protected function getHeaderActions(): array
    {
        return [
            $this->claimAction(),
            Action::make('report')
                ->label('Reportar un problema')
                ->icon('heroicon-o-plus')
                ->url(ReportIssue::url()),
        ];
    }

    /**
     * Adds an earlier (anonymous) report to this account. Requires the folio
     * plus its private access code: folios are sequential and guessable.
     */
    protected function claimAction(): Action
    {
        return Action::make('claim')
            ->label('Agregar ticket')
            ->icon('heroicon-o-link')
            ->color('gray')
            ->modalHeading('Agregar un ticket a mi cuenta')
            ->modalDescription('Escribe el folio y el código de acceso que aparecieron al enviar el reporte. Si no tienes el código, pídelo a Sistemas.')
            ->modalSubmitActionLabel('Agregar')
            ->schema([
                TextInput::make('folio')->label('Folio')->placeholder('TK-00012')->required()->maxLength(20),
                TextInput::make('code')->label('Código de acceso')->placeholder('K7QP-M3XA')->required()->maxLength(20),
            ])
            ->action(function (array $data, Action $action): void {
                try {
                    $this->rateLimit(self::CLAIM_RATE_LIMIT, 600, 'claim');
                } catch (TooManyRequestsException $e) {
                    Notification::make()->danger()->title('Demasiados intentos')
                        ->body("Intenta de nuevo en {$e->minutesUntilAvailable} minutos.")->send();
                    $action->halt();

                    return;
                }

                $folio = FolioLookup::normalize($data['folio']);
                $ticket = $folio ? Ticket::query()->where('folio', $folio)->first() : null;

                // Same message for an unknown folio and a wrong code.
                if ($ticket === null || ! $ticket->accessCodeMatches($data['code'])) {
                    Notification::make()->danger()->title('Folio o código incorrecto')->send();
                    $action->halt();

                    return;
                }

                if ($ticket->requester_user_id === auth()->id()) {
                    Notification::make()->info()->title("{$ticket->folio} ya está en tu cuenta")->send();

                    return;
                }

                if ($ticket->requester_user_id !== null) {
                    Notification::make()->danger()->title("{$ticket->folio} ya está ligado a otra cuenta")
                        ->body('Si es tuyo, comunícate con Sistemas.')->send();
                    $action->halt();

                    return;
                }

                // Direct update: linking an account isn't a status change, so no notification.
                $ticket->requester_user_id = auth()->id();
                $ticket->saveQuietly();

                Notification::make()->success()->title("{$ticket->folio} se agregó a tus tickets")->send();
            });
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Ticket::query()
                ->where('requester_user_id', auth()->id())
                ->with(['assignee', 'department', 'directorate']))
            ->defaultSort('created_at', 'desc')
            ->poll('10s')
            ->emptyStateHeading('Aún no tienes tickets')
            ->emptyStateDescription('Los reportes que hagas con tu sesión iniciada aparecerán aquí. Para agregar uno anterior usa "Agregar ticket" con su folio y código de acceso.')
            ->columns([
                TextColumn::make('folio')->label('Folio')->weight('bold')->searchable(),
                TextColumn::make('created_at')->label('Reportado')->date('d/m/Y H:i')->sortable()
                    ->description(fn (Ticket $record) => $record->created_at->diffForHumans()),
                TextColumn::make('topic')->label('Tema')
                    ->description(fn (Ticket $record) => $record->category->getLabel()),
                TextColumn::make('equipment_reference')->label('Equipo')->toggleable(),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('assignee.name')->label('Te atiende')->placeholder('Pendiente'),
                TextColumn::make('updated_at')->label('Última actualización')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(TicketStatus::class),
            ])
            ->recordActions([
                ViewAction::make()
                    ->modalHeading(fn (Ticket $record) => "Ticket {$record->folio}")
                    ->schema([
                        Section::make()
                            ->columns(2)
                            ->components([
                                TextEntry::make('status')->label('Estado')->badge(),
                                TextEntry::make('assignee.name')->label('Te atiende')->placeholder('Pendiente'),
                                TextEntry::make('topic')->label('Tema'),
                                TextEntry::make('equipment_reference')->label('Equipo'),
                                TextEntry::make('directorate_label')->label('Dirección')->placeholder('-'),
                                TextEntry::make('area')->label('Departamento')->placeholder('-'),
                                TextEntry::make('created_at')->label('Reportado')->dateTime('d/m/Y H:i'),
                                TextEntry::make('resolved_at')->label('Resuelto')->dateTime('d/m/Y H:i')->placeholder('-'),
                                TextEntry::make('description')->label('Tu reporte')->columnSpanFull(),
                                TextEntry::make('resolution')->label('Solución')->placeholder('Aún sin solución')->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}
