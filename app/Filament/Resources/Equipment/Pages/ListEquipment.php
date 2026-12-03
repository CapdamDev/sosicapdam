<?php

namespace App\Filament\Resources\Equipment\Pages;

use App\Enums\EquipmentStatus;
use App\Filament\Resources\Equipment\Actions\ImportGlpiAction;
use App\Filament\Resources\Equipment\EquipmentResource;
use App\Filament\Widgets\EquipmentStatsOverview;
use App\Models\Equipment;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListEquipment extends ListRecords
{
    protected static string $resource = EquipmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportGlpiAction::make(),
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            EquipmentStatsOverview::class,
        ];
    }

    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('Todos')->badge(Equipment::query()->count())];

        foreach (EquipmentStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->badge(Equipment::query()->where('status', $status)->count())
                ->badgeColor($status->getColor())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tabs;
    }
}
