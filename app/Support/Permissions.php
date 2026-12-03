<?php

namespace App\Support;

/**
 * Single source of truth for permission names. Seeders, policies and the
 * role editor all read from here, so adding a module means adding it once.
 */
final class Permissions
{
    public const SUPER_ADMIN_ROLE = 'Administrador';

    /** Module key => Spanish label. */
    public const MODULES = [
        'tickets' => 'Tickets de soporte',
        'directorates' => 'Direcciones',
        'departments' => 'Departamentos',
        'equipment' => 'Inventario de equipos',
        'networks' => 'Redes',
        'ip_addresses' => 'Direcciones IP',
        'users' => 'Usuarios',
        'roles' => 'Roles',
    ];

    /** Standard CRUD abilities => Spanish label. */
    public const ABILITIES = [
        'view' => 'Ver',
        'create' => 'Crear',
        'update' => 'Editar',
        'delete' => 'Eliminar',
    ];

    /** Permissions that are not plain CRUD. */
    public const EXTRA = [
        'ip_addresses.ping' => 'Direcciones IP: verificar con ping',
        'tools.network_calculator' => 'Herramientas: calculadora de redes',
    ];

    /** @return array<string, string> permission name => label */
    public static function all(): array
    {
        $permissions = [];

        foreach (self::MODULES as $module => $moduleLabel) {
            foreach (self::ABILITIES as $ability => $abilityLabel) {
                $permissions["{$module}.{$ability}"] = "{$moduleLabel}: {$abilityLabel}";
            }
        }

        return $permissions + self::EXTRA;
    }

    /**
     * Default roles and their permissions. The super admin role holds every
     * permission explicitly (no Gate::before bypass), so policy rules such as
     * "cannot delete yourself" still apply to administrators.
     *
     * @return array<string, list<string>>
     */
    public static function defaultRoles(): array
    {
        $all = array_keys(self::all());
        $operational = array_filter($all, fn (string $p) => ! str_starts_with($p, 'users.') && ! str_starts_with($p, 'roles.'));
        $readOnly = array_filter($all, fn (string $p) => str_ends_with($p, '.view') && ! str_starts_with($p, 'users.') && ! str_starts_with($p, 'roles.'));

        return [
            self::SUPER_ADMIN_ROLE => $all,
            'Técnico' => array_values($operational),
            'Consulta' => [...array_values($readOnly), 'tools.network_calculator'],
        ];
    }
}
