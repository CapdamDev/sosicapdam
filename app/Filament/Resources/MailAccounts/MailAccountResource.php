<?php

namespace App\Filament\Resources\MailAccounts;

use App\Filament\Resources\MailAccounts\Pages\CreateMailAccount;
use App\Filament\Resources\MailAccounts\Pages\EditMailAccount;
use App\Filament\Resources\MailAccounts\Pages\ListMailAccounts;
use App\Filament\Resources\MailAccounts\Pages\ViewMailAccount;
use App\Filament\Resources\MailAccounts\RelationManagers\BackupsRelationManager;
use App\Filament\Resources\MailAccounts\Schemas\MailAccountForm;
use App\Filament\Resources\MailAccounts\Schemas\MailAccountInfolist;
use App\Filament\Resources\MailAccounts\Tables\MailAccountsTable;
use App\Models\MailAccount;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class MailAccountResource extends Resource
{
    protected static ?string $model = MailAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Inventario';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'correo';

    protected static ?string $pluralModelLabel = 'correos';

    protected static ?string $slug = 'correos';

    protected static ?string $recordTitleAttribute = 'address';

    /** Badge: mailboxes that need a backup. */
    public static function getNavigationBadge(): ?string
    {
        $count = MailAccount::query()->where('is_active', true)->atLeastFull(MailAccount::WARNING_PERCENT)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return MailAccount::query()->where('is_active', true)->atLeastFull(MailAccount::DANGER_PERCENT)->exists() ? 'danger' : 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Buzones al '.MailAccount::WARNING_PERCENT.' % o más';
    }

    public static function form(Schema $schema): Schema
    {
        return MailAccountForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MailAccountInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MailAccountsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [BackupsRelationManager::class];
    }

    /** Find an account by its address or by the name of anyone who uses it. */
    public static function getGloballySearchableAttributes(): array
    {
        return ['address', 'display_name', 'holders.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var MailAccount $record */
        return array_filter([
            'Usuarios' => $record->holders->pluck('name')->implode(', ') ?: null,
            'Buzón' => $record->usagePercent() !== null ? $record->usagePercent().' %' : null,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMailAccounts::route('/'),
            'create' => CreateMailAccount::route('/create'),
            'view' => ViewMailAccount::route('/{record}'),
            'edit' => EditMailAccount::route('/{record}/edit'),
        ];
    }
}
