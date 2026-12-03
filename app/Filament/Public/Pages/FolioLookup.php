<?php

namespace App\Filament\Public\Pages;

use App\Filament\Public\Components\PublicLinks;
use App\Models\Ticket;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use DanHarrin\LivewireRateLimiting\WithRateLimiting;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\SimplePage;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Public status check by folio, no login. Folios are sequential and easy to
 * guess, so this shows only status, type and dates: never names, the
 * description or the solution (those are in "Mis tickets" for the owner).
 *
 * @property-read Schema $form
 */
class FolioLookup extends SimplePage
{
    use WithRateLimiting;

    public const RATE_LIMIT = 30;

    /** @var array{folio?: ?string} */
    public ?array $data = [];

    public ?int $ticketId = null;

    public bool $searched = false;

    public static function url(): string
    {
        return route('filament.public.lookup');
    }

    public function mount(): void
    {
        $this->form->fill(['folio' => request()->query('folio')]);

        if (filled(request()->query('folio'))) {
            $this->search();
        }
    }

    public function getTitle(): string|Htmlable
    {
        return 'Consultar folio';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Revisa el estado de un reporte con su folio';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                TextInput::make('folio')
                    ->label('Folio')
                    ->placeholder('TK-00001')
                    ->required()
                    ->maxLength(20)
                    ->autofocus(),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('search')
                ->footer([
                    Actions::make([
                        Action::make('search')->label('Consultar')->icon('heroicon-o-magnifying-glass')->submit('search'),
                    ])->fullWidth(),
                ]),

            Callout::make('No encontramos ese folio')
                ->description('Revisa que esté bien escrito, por ejemplo TK-00012.')
                ->warning()
                ->visible(fn () => $this->searched && $this->ticket() === null),

            Section::make(fn () => $this->ticket()?->folio)
                ->visible(fn () => $this->ticket() !== null)
                ->columns(2)
                ->components([
                    TextEntry::make('lookup_status')->label('Estado')->badge()
                        ->state(fn () => $this->ticket()?->status)
                        ->size('lg'),
                    TextEntry::make('lookup_taken')->label('Atención')
                        ->state(fn () => $this->ticket()?->assigned_to ? 'Un técnico ya lo está atendiendo' : 'En espera de un técnico'),
                    TextEntry::make('lookup_topic')->label('Tema')
                        ->state(fn () => $this->ticket() ? $this->ticket()->category->getLabel().' · '.$this->ticket()->topic->getLabel() : null),
                    TextEntry::make('lookup_created')->label('Reportado')
                        ->state(fn () => $this->ticket()?->created_at?->format('d/m/Y H:i')),
                    TextEntry::make('lookup_updated')->label('Última actualización')
                        ->state(fn () => $this->ticket()?->updated_at?->diffForHumans()),
                    TextEntry::make('lookup_resolved')->label('Resuelto')
                        ->state(fn () => $this->ticket()?->resolved_at?->format('d/m/Y H:i'))
                        ->placeholder('-'),
                ]),

            PublicLinks::make(except: ['lookup']),
        ]);
    }

    public function search(): void
    {
        try {
            $this->rateLimit(self::RATE_LIMIT, 600);
        } catch (TooManyRequestsException $e) {
            $this->addError('data.folio', "Demasiadas consultas. Intenta de nuevo en {$e->minutesUntilAvailable} minutos.");

            return;
        }

        $folio = self::normalize((string) ($this->data['folio'] ?? ''));
        $this->ticketId = $folio === null ? null : Ticket::query()->where('folio', $folio)->value('id');
        $this->searched = true;
    }

    /** Accepts "TK-00012", "tk 12", "12". */
    public static function normalize(string $input): ?string
    {
        if (! preg_match('/^\s*(?:tk)?[\s-]*0*(\d{1,7})\s*$/i', $input, $m)) {
            return null;
        }

        return sprintf('TK-%05d', (int) $m[1]);
    }

    private function ticket(): ?Ticket
    {
        return $this->ticketId ? Ticket::query()->find($this->ticketId) : null;
    }
}
