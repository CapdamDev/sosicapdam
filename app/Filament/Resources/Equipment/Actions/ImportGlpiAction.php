<?php

namespace App\Filament\Resources\Equipment\Actions;

use App\Filament\Resources\Networks\Schemas\NetworkForm;
use App\Models\Equipment;
use App\Support\Import\GlpiImportReport;
use App\Support\Import\GlpiInventoryImporter;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Two-step import: upload the GLPI CSV, review a dry-run preview, confirm.
 * All the logic lives in GlpiInventoryImporter (also used by the
 * `inventory:import-glpi` command).
 */
class ImportGlpiAction
{
    /** @var array<string, GlpiImportReport|string> preview cache per file+prefix for the current request */
    private static array $previews = [];

    public static function make(): Action
    {
        return Action::make('importGlpi')
            ->label('Importar desde GLPI')
            ->icon('heroicon-o-arrow-up-tray')
            ->color('gray')
            ->authorize(fn () => auth()->user()->can('create', Equipment::class) && auth()->user()->can('equipment.update'))
            ->modalHeading('Importar equipos desde GLPI')
            ->modalWidth(Width::SevenExtraLarge)
            ->modalSubmitActionLabel('Importar')
            ->steps([
                Step::make('Archivo')
                    ->description('CSV exportado de GLPI')
                    ->schema([
                        FileUpload::make('file')
                            ->label('Archivo CSV')
                            ->helperText('En GLPI: Activos › Computadoras › exportar lista como CSV. Columnas usadas: Nombre, Usuario alterno, UUID (IP), Número de serie, Tipo, Sistema Operativo y Ubicación (sede).')
                            ->disk('local')
                            ->directory('imports')
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                            ->maxSize(5120)
                            ->required(),
                        Select::make('prefix')
                            ->label('Máscara para redes nuevas')
                            ->helperText('Si una IP no pertenece a ninguna red registrada, se crea su red con esta máscara.')
                            ->options(NetworkForm::prefixOptions(16, 30))
                            ->default(24)
                            ->required(),
                    ]),
                Step::make('Vista previa')
                    ->description('Revisa antes de guardar')
                    ->schema([
                        Callout::make('No se puede importar el archivo')
                            ->description(fn (Get $get) => self::error($get))
                            ->danger()
                            ->visible(fn (Get $get) => self::error($get) !== null),
                        TextEntry::make('preview_summary')
                            ->hiddenLabel()
                            ->size('lg')
                            ->weight('bold')
                            ->state(fn (Get $get) => self::report($get)?->summary())
                            ->visible(fn (Get $get) => self::report($get) !== null),
                        TextEntry::make('preview_warnings')
                            ->hiddenLabel()
                            ->color('warning')
                            ->state(fn (Get $get) => ($count = self::report($get)?->warningCount())
                                ? "{$count} aviso(s): revisa la columna Avisos. Las filas con avisos se importan igual, salvo las marcadas como Omitir."
                                : null)
                            ->visible(fn (Get $get) => (self::report($get)?->warningCount() ?? 0) > 0),
                        RepeatableEntry::make('preview_rows')
                            ->hiddenLabel()
                            ->state(fn (Get $get) => self::report($get)?->rows ?? [])
                            ->visible(fn (Get $get) => self::report($get) !== null)
                            ->table([
                                TableColumn::make('Línea'),
                                TableColumn::make('Acción'),
                                TableColumn::make('Inventario'),
                                TableColumn::make('Nombre'),
                                TableColumn::make('Responsable'),
                                TableColumn::make('IP'),
                                TableColumn::make('Avisos'),
                            ])
                            ->schema([
                                TextEntry::make('line'),
                                TextEntry::make('action')
                                    ->badge()
                                    ->color(fn (string $state) => match ($state) {
                                        GlpiImportReport::CREATE => 'success',
                                        GlpiImportReport::UPDATE => 'info',
                                        default => 'danger',
                                    }),
                                TextEntry::make('inventory_number')->placeholder('-'),
                                TextEntry::make('hostname'),
                                TextEntry::make('assigned_to')->placeholder('-'),
                                TextEntry::make('ip')->placeholder('-'),
                                TextEntry::make('warnings')
                                    ->color('warning')
                                    ->listWithLineBreaks()
                                    ->placeholder('-'),
                            ]),
                    ]),
            ])
            ->action(function (array $data, GlpiInventoryImporter $importer, Action $action): void {
                $path = Storage::disk('local')->path($data['file']);

                try {
                    $report = $importer->import($path, (int) $data['prefix']);
                } catch (InvalidArgumentException $e) {
                    Notification::make()->danger()->title('No se pudo importar')->body($e->getMessage())->send();
                    $action->halt();

                    return;
                } finally {
                    Storage::disk('local')->delete($data['file']);
                }

                Notification::make()
                    ->success()
                    ->title('Importación terminada')
                    ->body($report->summary().($report->warningCount() ? " · {$report->warningCount()} aviso(s)" : ''))
                    ->persistent()
                    ->send();
            });
    }

    private static function report(Get $get): ?GlpiImportReport
    {
        $result = self::preview($get);

        return $result instanceof GlpiImportReport ? $result : null;
    }

    private static function error(Get $get): ?string
    {
        $result = self::preview($get);

        return is_string($result) ? $result : null;
    }

    /** Dry-runs the uploaded file once per request; returns the report or an error message. */
    private static function preview(Get $get): GlpiImportReport|string|null
    {
        $path = self::uploadedPath($get('file'));

        if ($path === null) {
            return null;
        }

        $prefix = (int) ($get('prefix') ?: 24);
        $key = $path.'|'.$prefix;

        try {
            return self::$previews[$key] ??= app(GlpiInventoryImporter::class)->preview($path, $prefix);
        } catch (InvalidArgumentException $e) {
            return self::$previews[$key] = $e->getMessage();
        }
    }

    /** FileUpload state is a temporary upload before submit, a stored path after. */
    private static function uploadedPath(mixed $state): ?string
    {
        $file = is_array($state) ? collect($state)->first() : $state;

        return match (true) {
            $file instanceof TemporaryUploadedFile => $file->getRealPath(),
            is_string($file) && Storage::disk('local')->exists($file) => Storage::disk('local')->path($file),
            default => null,
        };
    }
}
