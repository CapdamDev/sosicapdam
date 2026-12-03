<?php

namespace App\Filament\Schemas;

use App\Models\Department;
use App\Models\Directorate;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Validation\Rule;

/**
 * Dirección > Departamento fields, shared by the public ticket form and the
 * staff ticket form. With an empty catalog both are free text; once
 * direcciones exist, they become linked selects with a free-text fallback
 * for a departamento that isn't listed.
 *
 * State keys: directorate_id | directorate_name, department_id | area_name.
 */
class OrganizationFields
{
    /** @return list<Component> */
    public static function make(): array
    {
        $hasCatalog = Directorate::query()->exists();

        return [
            Select::make('directorate_id')
                ->label('Dirección')
                ->options(fn () => Directorate::query()->orderBy('name')->pluck('name', 'id'))
                ->searchable()
                ->placeholder('Selecciona tu dirección')
                ->required()
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('department_id', null))
                ->visible($hasCatalog),
            TextInput::make('directorate_name')
                ->label('Dirección')
                ->placeholder('Ej. Dirección Comercial')
                ->required()
                ->maxLength(150)
                ->visible(! $hasCatalog),

            Select::make('department_id')
                ->label('Departamento')
                ->options(fn (Get $get) => self::departmentsOf($get('directorate_id')))
                ->searchable()
                ->placeholder('Selecciona tu departamento')
                ->helperText('¿No aparece? Déjalo vacío y escríbelo abajo.')
                ->live()
                ->rule(fn (Get $get) => Rule::exists('departments', 'id')->where('directorate_id', $get('directorate_id')))
                ->visible(fn (Get $get) => $hasCatalog && self::departmentsOf($get('directorate_id')) !== []),
            TextInput::make('area_name')
                ->label(fn (Get $get) => $hasCatalog && self::departmentsOf($get('directorate_id')) !== [] ? 'Otro departamento' : 'Departamento / área')
                ->required(fn (Get $get) => blank($get('department_id')))
                ->maxLength(150)
                ->visible(fn (Get $get) => blank($get('department_id'))),
        ];
    }

    /** @return array<int, string> */
    private static function departmentsOf(mixed $directorateId): array
    {
        if (blank($directorateId)) {
            return [];
        }

        return Department::query()
            ->where('directorate_id', $directorateId)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
