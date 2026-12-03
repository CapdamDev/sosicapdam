<?php

namespace App\Filament\Public\Pages;

use App\Enums\TicketCategory;
use App\Enums\TicketTopic;
use App\Filament\Public\Components\PublicLinks;
use App\Filament\Schemas\OrganizationFields;
use App\Models\Ticket;
use App\Support\Tickets\NewTicketNotifier;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use DanHarrin\LivewireRateLimiting\WithRateLimiting;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\SimplePage;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\Rule;

/**
 * Public "report a problem" form (no login). Lives in the "public" panel at "/".
 * Urgency is deliberately not asked here: technicians set it.
 *
 * @property-read Schema $form
 */
class ReportIssue extends SimplePage
{
    use WithRateLimiting;

    /** Max reports per visitor IP in RATE_LIMIT_SECONDS. */
    public const RATE_LIMIT = 5;

    public const RATE_LIMIT_SECONDS = 600;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** Folio of the ticket just created; switches the page to the confirmation view. */
    public ?string $folio = null;

    /** Shown once after submitting, so an anonymous reporter can later add the ticket to an account. */
    public ?string $accessCode = null;

    public static function url(): string
    {
        return route('filament.public.report');
    }

    public function mount(): void
    {
        $this->fillForm();
    }

    /** Signed-in reporters get their name prefilled (they can still change it). */
    private function fillForm(): void
    {
        $user = auth()->user();

        $this->form->fill($user ? [
            'requester_first_name' => $user->name,
            'requester_last_name' => $user->last_name,
        ] : []);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Reportar un problema';
    }

    public function getHeading(): string|Htmlable|null
    {
        return $this->folio ? 'Reporte enviado' : 'Reportar un problema';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->folio ? null : 'Departamento de Sistemas · CAPDAM';
    }

    public function getMaxWidth(): Width|string|null
    {
        return Width::ThreeExtraLarge;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                ToggleButtons::make('category')
                    ->label('¿Qué tipo de problema es?')
                    ->options(TicketCategory::class)
                    ->required()
                    ->inline()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('topic', null))
                    ->helperText(fn (Get $get) => self::categoryFrom($get)?->getDescription()
                        ?? 'Soporte general: internet, red, Empress System, AGUACOM, equipo. Software: programación, accesos, credenciales, contraseñas.'),
                Select::make('topic')
                    ->label('Tema')
                    ->placeholder('Elige primero el tipo de problema')
                    ->options(fn (Get $get) => self::categoryFrom($get)?->topicOptions() ?? [])
                    ->disabled(fn (Get $get) => self::categoryFrom($get) === null)
                    ->required()
                    ->rule(fn (Get $get) => Rule::in(array_keys(self::categoryFrom($get)?->topicOptions() ?? []))),

                Section::make('Tus datos')
                    ->compact()
                    ->columns(['default' => 1, 'sm' => 3])
                    ->components([
                        TextInput::make('requester_first_name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('requester_last_name')
                            ->label('Apellidos')
                            ->helperText('Opcional')
                            ->maxLength(150),
                        TextInput::make('requester_phone')
                            ->label('Extensión o teléfono')
                            ->helperText('Opcional, para contactarte')
                            ->maxLength(50),
                    ]),

                Section::make('¿Dónde está el problema?')
                    ->compact()
                    ->columns(['default' => 1, 'sm' => 2])
                    ->components([
                        ...OrganizationFields::make(),
                        TextInput::make('equipment_reference')
                            ->label('Equipo / PC')
                            ->placeholder('Ej. DK-CXGX-24')
                            ->helperText('Nombre del equipo o número de la etiqueta. Si no lo sabes, descríbelo (ej. "PC de recepción").')
                            ->required()
                            ->maxLength(150)
                            ->columnSpanFull(),
                    ]),

                Textarea::make('description')
                    ->label('Describe el problema')
                    ->placeholder('¿Qué pasa? ¿Desde cuándo? ¿Aparece algún mensaje de error?')
                    ->required()
                    ->minLength(10)
                    ->maxLength(5000)
                    ->rows(5),

                // Honeypot: invisible to people, bots tend to fill it.
                TextInput::make('website')
                    ->hiddenLabel()
                    ->autocomplete('off')
                    ->extraFieldWrapperAttributes(['style' => 'position:absolute;left:-10000px;', 'aria-hidden' => 'true'])
                    ->extraInputAttributes(['tabindex' => '-1']),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('submit')
                ->footer([
                    Actions::make([
                        Action::make('submit')
                            ->label('Enviar reporte')
                            ->icon('heroicon-o-paper-airplane')
                            ->submit('submit'),
                    ])->fullWidth(),
                ])
                ->visible(fn () => $this->folio === null),

            Callout::make(fn () => "Tu folio es {$this->folio}")
                ->description(fn () => auth()->check()
                    ? 'El equipo de Sistemas ya recibió tu reporte. Puedes seguirlo en "Mis tickets"; te avisaremos cuando cambie.'
                    : 'El equipo de Sistemas ya recibió tu reporte y te contactará. Guarda el folio para consultarlo en "Consultar un folio".')
                ->success()
                ->visible(fn () => $this->folio !== null),
            Callout::make(fn () => "Código de acceso: {$this->accessCode}")
                ->description('Guárdalo junto con el folio. Si creas una cuenta, con los dos puedes agregar este reporte a "Mis tickets" y ver la solución. No lo compartas: el folio solo no basta para verlo.')
                ->info()
                ->visible(fn () => $this->folio !== null && $this->accessCode !== null && auth()->guest()),
            Actions::make([
                Action::make('again')
                    ->label('Reportar otro problema')
                    ->color('gray')
                    ->action(function (): void {
                        $this->folio = null;
                        $this->accessCode = null;
                        $this->fillForm();
                    }),
                Action::make('mine')
                    ->label('Ver mis tickets')
                    ->url(fn () => MyTickets::getUrl(panel: 'public'))
                    ->visible(fn () => auth()->check()),
                Action::make('lookup')
                    ->label('Consultar este folio')
                    ->color('gray')
                    ->url(fn () => FolioLookup::url().'?folio='.urlencode((string) $this->folio))
                    ->visible(fn () => auth()->guest()),
            ])
                ->fullWidth()
                ->visible(fn () => $this->folio !== null),

            PublicLinks::make(except: ['report'])->visible(fn () => $this->folio === null),
        ]);
    }

    public function submit(NewTicketNotifier $notifier): void
    {
        try {
            $this->rateLimit(self::RATE_LIMIT, self::RATE_LIMIT_SECONDS);
        } catch (TooManyRequestsException $e) {
            Notification::make()
                ->danger()
                ->title('Demasiados reportes')
                ->body("Intenta de nuevo en {$e->minutesUntilAvailable} minutos o llama a Sistemas.")
                ->send();

            return;
        }

        $data = $this->form->getState();

        // A bot filled the honeypot: act as if it worked, store nothing.
        if (filled($data['website'] ?? null)) {
            $this->folio = 'TK-00000';
            $this->accessCode = Ticket::formatAccessCode(Ticket::newAccessCode());

            return;
        }

        unset($data['website']);
        $data['topic'] = TicketTopic::from($data['topic']);

        $ticket = new Ticket($data);
        $ticket->requester_ip = request()->ip();
        $ticket->requester_user_id = auth()->id();
        $ticket->save();
        $ticket->refresh();

        $notifier->notify($ticket);

        $this->folio = $ticket->folio;
        $this->accessCode = $ticket->formatted_access_code;
    }

    private static function categoryFrom(Get $get): ?TicketCategory
    {
        $state = $get('category');

        return $state instanceof TicketCategory ? $state : TicketCategory::tryFrom((string) $state);
    }
}
