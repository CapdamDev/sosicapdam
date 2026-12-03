<?php

namespace App\Filament\Public\Pages;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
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

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $navigationLabel = 'Mis tickets';

    protected static ?string $title = 'Mis tickets';

    protected static ?string $slug = 'mis-tickets';

    protected static ?int $navigationSort = 1;

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('report')
                ->label('Reportar un problema')
                ->icon('heroicon-o-plus')
                ->url(ReportIssue::url()),
        ];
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
            ->emptyStateDescription('Los reportes que hagas con tu sesión iniciada aparecerán aquí.')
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
