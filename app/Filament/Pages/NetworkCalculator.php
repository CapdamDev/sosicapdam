<?php

namespace App\Filament\Pages;

use App\Enums\IpStatus;
use App\Filament\Resources\Networks\NetworkResource;
use App\Filament\Resources\Networks\Schemas\NetworkForm;
use App\Models\IpAddress;
use App\Models\Network;
use App\Support\Network\Pinger;
use App\Support\Network\Subnet;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;
use UnitEnum;

/**
 * IPv4 subnet calculator: range details, subnetting, sizing by host count
 * and a lookup of any IP against the registered networks.
 *
 * @property-read Schema $form
 */
class NetworkCalculator extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Red';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Calculadora de redes';

    protected static ?string $title = 'Calculadora de redes';

    protected static ?string $slug = 'calculadora-redes';

    /** @var array{cidr?: ?string, split_prefix?: ?int, hosts_needed?: ?int, check_ip?: ?string} */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('tools.network_calculator') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(['cidr' => '192.168.1.0/24']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(4)
            ->components([
                TextInput::make('cidr')
                    ->label('Red / máscara')
                    ->placeholder('192.168.1.0/24 o 192.168.1.10 255.255.255.0')
                    ->live(debounce: 400)
                    ->afterStateUpdated(fn () => $this->data['split_prefix'] = null)
                    ->columnSpan(2),
                Select::make('split_prefix')
                    ->label('Dividir en subredes de')
                    ->placeholder('Sin dividir')
                    ->options(function (): array {
                        $subnet = $this->subnet();

                        return $subnet && $subnet->prefix < 32
                            ? NetworkForm::prefixOptions($subnet->prefix + 1, min($subnet->prefix + 8, 32))
                            : [];
                    })
                    ->live(),
                TextInput::make('hosts_needed')
                    ->label('Hosts necesarios')
                    ->helperText('Sugiere la máscara mínima.')
                    ->integer()
                    ->minValue(1)
                    ->live(debounce: 400),
                TextInput::make('check_ip')
                    ->label('Verificar una IP')
                    ->placeholder('192.168.1.50')
                    ->helperText('Comprueba si está dentro del rango y si está registrada.')
                    ->live(debounce: 400)
                    ->columnSpan(2),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos')
                ->components([Form::make([EmbeddedSchema::make('form')])]),

            Callout::make('Entrada no válida')
                ->description(fn () => $this->subnetError())
                ->danger()
                ->visible(fn () => filled($this->data['cidr'] ?? null) && $this->subnet() === null),

            Section::make(fn () => 'Resultado: '.$this->subnet()?->cidr())
                ->visible(fn () => $this->subnet() !== null)
                ->headerActions([$this->registerNetworkAction()])
                ->components([
                    Grid::make(['default' => 2, 'lg' => 4])->components([
                        $this->entry('network', 'Dirección de red'),
                        $this->entry('mask', 'Máscara'),
                        $this->entry('wildcard', 'Wildcard'),
                        $this->entry('broadcast', 'Broadcast'),
                        $this->entry('first_host', 'Primer host'),
                        $this->entry('last_host', 'Último host'),
                        $this->entry('usable_hosts', 'Hosts utilizables', number: true),
                        $this->entry('size', 'Total de direcciones', number: true),
                        $this->entry('class', 'Clase'),
                        $this->entry('scope', 'Tipo'),
                        TextEntry::make('binary_mask')
                            ->label('Máscara en binario')
                            ->fontFamily('mono')
                            ->state(fn () => $this->subnet() ? $this->binary($this->subnet()->mask()) : null)
                            ->columnSpan(2),
                    ]),
                    TextEntry::make('registered_as')
                        ->label('Red registrada')
                        ->state(fn () => $this->registeredNetwork()?->name)
                        ->placeholder('Este segmento no está registrado en el sistema.')
                        ->url(fn () => ($network = $this->registeredNetwork())
                            ? NetworkResource::getUrl('view', ['record' => $network])
                            : null)
                        ->color('primary'),
                ]),

            Section::make('Tamaño sugerido')
                ->visible(fn () => (int) ($this->data['hosts_needed'] ?? 0) > 0)
                ->components([
                    TextEntry::make('suggested_prefix')
                        ->hiddenLabel()
                        ->size('lg')
                        ->state(function (): string {
                            $needed = (int) $this->data['hosts_needed'];
                            $prefix = $this->prefixForHosts($needed);

                            if ($prefix === null) {
                                return 'Ninguna subred IPv4 tiene tantos hosts.';
                            }

                            $subnet = new Subnet('0.0.0.0', $prefix);

                            return sprintf(
                                'Para %s hosts usa /%d (%s): %s hosts utilizables, %s libres de margen.',
                                number_format($needed), $prefix, $subnet->mask(),
                                number_format($subnet->usableHosts()), number_format($subnet->usableHosts() - $needed),
                            );
                        }),
                ]),

            Section::make(fn () => 'Subredes /'.($this->data['split_prefix'] ?? ''))
                ->description(fn () => $this->splitDescription())
                ->visible(fn () => $this->subnet() !== null && filled($this->data['split_prefix'] ?? null))
                ->collapsible()
                ->components([
                    KeyValueEntry::make('subnets')
                        ->hiddenLabel()
                        ->keyLabel('Subred')
                        ->valueLabel('Hosts utilizables · broadcast')
                        ->state(fn () => $this->splitRows()),
                ]),

            Section::make(fn () => 'Verificación de '.($this->data['check_ip'] ?? ''))
                ->visible(fn () => filled($this->data['check_ip'] ?? null))
                ->headerActions([$this->pingAction()])
                ->components([
                    Grid::make(['default' => 1, 'lg' => 3])->components([
                        TextEntry::make('check_in_range')
                            ->label('¿Dentro del rango calculado?')
                            ->badge()
                            ->state(fn () => $this->checkInRange())
                            ->color(fn (string $state) => str_starts_with($state, 'Sí') ? 'success' : 'danger'),
                        TextEntry::make('check_network')
                            ->label('Red registrada que la contiene')
                            ->state(fn () => $this->checkedNetwork()?->name)
                            ->placeholder('Ninguna')
                            ->url(fn () => ($network = $this->checkedNetwork())
                                ? NetworkResource::getUrl('view', ['record' => $network])
                                : null)
                            ->color('primary'),
                        TextEntry::make('check_status')
                            ->label('Estado en el sistema')
                            ->badge()
                            ->state(fn () => $this->checkedStatusLabel())
                            ->color(fn () => $this->checkedIp()?->status->getColor() ?? 'gray'),
                    ]),
                ]),
        ]);
    }

    private function entry(string $key, string $label, bool $number = false): TextEntry
    {
        return TextEntry::make("result_{$key}")
            ->label($label)
            ->weight('bold')
            ->copyable()
            ->state(function () use ($key, $number) {
                $value = $this->subnet()?->toArray()[$key] ?? null;

                return $number && $value !== null ? number_format($value) : $value;
            });
    }

    public function subnet(): ?Subnet
    {
        try {
            return filled($this->data['cidr'] ?? null) ? Subnet::parse($this->data['cidr']) : null;
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function subnetError(): ?string
    {
        try {
            Subnet::parse($this->data['cidr'] ?? '');
        } catch (InvalidArgumentException $e) {
            return $e->getMessage().' Usa el formato 192.168.1.0/24 o 192.168.1.0 255.255.255.0.';
        }

        return null;
    }

    private function registeredNetwork(): ?Network
    {
        $subnet = $this->subnet();

        return $subnet
            ? Network::query()->where('network_address', $subnet->network())->where('prefix', $subnet->prefix)->first()
            : null;
    }

    private function binary(string $address): string
    {
        return implode('.', array_map(
            fn (string $octet) => str_pad(decbin((int) $octet), 8, '0', STR_PAD_LEFT),
            explode('.', $address),
        ));
    }

    public function prefixForHosts(int $hosts): ?int
    {
        for ($prefix = 32; $prefix >= 1; $prefix--) {
            if ((new Subnet('0.0.0.0', $prefix))->usableHosts() >= $hosts) {
                return $prefix;
            }
        }

        return null;
    }

    private function splitDescription(): ?string
    {
        $subnet = $this->subnet();
        $prefix = (int) ($this->data['split_prefix'] ?? 0);

        if (! $subnet || $prefix <= $subnet->prefix) {
            return null;
        }

        $count = 2 ** ($prefix - $subnet->prefix);

        return number_format($count).' subredes'.($count > 256 ? ' (se muestran las primeras 256)' : '');
    }

    /** @return array<string, string> */
    private function splitRows(): array
    {
        $subnet = $this->subnet();
        $prefix = (int) ($this->data['split_prefix'] ?? 0);

        if (! $subnet || $prefix <= $subnet->prefix) {
            return [];
        }

        $rows = [];

        foreach ($subnet->split($prefix) as $child) {
            $rows[$child->cidr()] = sprintf(
                '%s – %s · %s',
                $child->firstHost(), $child->lastHost(), $child->broadcast(),
            );
        }

        return $rows;
    }

    private function validCheckIp(): ?string
    {
        $ip = trim((string) ($this->data['check_ip'] ?? ''));

        return Subnet::isValidAddress($ip) ? $ip : null;
    }

    private function checkInRange(): string
    {
        $ip = $this->validCheckIp();
        $subnet = $this->subnet();

        return match (true) {
            $ip === null => 'IP no válida',
            $subnet === null => 'Sin red calculada',
            $subnet->isUsableHost($ip) => 'Sí, es un host utilizable',
            $subnet->contains($ip) => 'No: es la dirección de red o broadcast',
            default => 'No, está fuera del rango',
        };
    }

    private function checkedNetwork(): ?Network
    {
        $ip = $this->validCheckIp();

        return $ip ? Network::containing($ip) : null;
    }

    private function checkedIp(): ?IpAddress
    {
        $ip = $this->validCheckIp();

        return $ip ? IpAddress::query()->with('equipment')->where('address', $ip)->first() : null;
    }

    private function checkedStatusLabel(): string
    {
        $record = $this->checkedIp();

        if ($record === null) {
            return $this->checkedNetwork() ? 'Libre (sin registro)' : 'No registrada';
        }

        $who = $record->equipment?->inventory_number ?? $record->hostname;

        return $record->status->getLabel().($record->status === IpStatus::Assigned && $who ? " a {$who}" : '');
    }

    private function pingAction(): Action
    {
        return Action::make('ping')
            ->label('Ping')
            ->icon('heroicon-o-signal')
            ->visible(fn () => $this->validCheckIp() !== null && auth()->user()->can('ip_addresses.ping'))
            ->action(function (Pinger $pinger): void {
                $ip = $this->validCheckIp();
                $alive = $pinger->isAlive($ip);

                $this->checkedIp()?->forceFill([
                    'last_ping_ok' => $alive,
                    'last_seen_at' => $alive ? now() : $this->checkedIp()->last_seen_at,
                ])->saveQuietly();

                $alive
                    ? Notification::make()->success()->title("{$ip} responde")->send()
                    : Notification::make()->warning()->title("{$ip} no responde")->body('Puede estar libre, apagada o bloqueando ICMP.')->send();
            });
    }

    private function registerNetworkAction(): Action
    {
        return Action::make('registerNetwork')
            ->label('Registrar esta red')
            ->icon('heroicon-o-plus')
            ->visible(fn () => $this->subnet() !== null
                && $this->subnet()->prefix <= 30
                && $this->registeredNetwork() === null
                && auth()->user()->can('create', Network::class))
            ->url(fn () => NetworkResource::getUrl('create', [
                'network_address' => $this->subnet()?->network(),
                'prefix' => $this->subnet()?->prefix,
            ]));
    }
}
