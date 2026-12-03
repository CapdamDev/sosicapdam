# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

IT support system ("Soporte de Sistemas") for the Sistemas department of CAPDAM. Laravel 13 + Filament 5 (Livewire 4) with two panels: `public` at `/` (ticket form, no login) and `admin` at `/admin` (staff), Spatie Laravel Permission for roles. UI text is **Spanish** (`APP_LOCALE=es`); code identifiers, table and column names are English. More modules are planned: extend the existing patterns instead of adding parallel ones.

## Commands

```sh
docker compose up -d                      # MySQL 8 on 127.0.0.1:3310 (db/user/pass: sosicapdam)
php artisan migrate:fresh --seed          # roles + admin@capdam.local / password; demo data when APP_ENV=local
php artisan serve                         # http://localhost:8000 (public form) and /admin
php artisan test --compact                # full suite
php artisan test --compact --filter=SubnetTest          # one class / method
vendor/bin/pint                           # format (run before finishing)
```

- Tests use the MySQL database `sosicapdam_test` in the same container (set in `phpunit.xml`). PHP here has no `pdo_sqlite` and no `bcmath`, so don't switch tests to SQLite or add packages that need bcmath (e.g. `laravel-lang/common`). Spanish validation messages are hand-maintained in `lang/es/`.
- Node is not installed. Don't add custom Tailwind classes or Blade views that need a Vite build; build UI from Filament schema components (Section, TextEntry, Callout, KeyValueEntry...) like `NetworkCalculator` does.

## Production

Production (`https://soporte.capdam.gob.mx`, server 187.218.240.83) runs **only in Docker**: `Dockerfile` (php:8.5-apache) + `docker-compose.prod.yml` (app on `127.0.0.1:8092` (the server is shared; 8080/8090/8091/8095 belong to other apps), MySQL 8.4 with no exposed port), behind Cloudflare (Full strict) and the host's Apache reverse proxy with certbot (`docker/apache/soporte.capdam.gob.mx.conf`). The host's own PHP is 8.3 and must not be used. Fix runtime/version problems in the image, never by pinning `config.platform.php` in composer.json. `docker/entrypoint.sh` runs migrations, the idempotent `RolesAndPermissionsSeeder` (so new modules' permissions reach existing roles) and caches config on every start. `docker/backup.sh` is the nightly cron backup (02:00, `~/backups/sosicapdam`, 30 days). `bootstrap/app.php` trusts all proxies, which is safe only because the container port is bound to localhost. The full procedure is in `DEPLOY.md`. To test the prod stack locally, copy the compose file to a scratch dir with its own `.env` and a different project `name:` so it doesn't clash with the dev `docker-compose.yml`.

## Architecture

**Permissions**: `app/Support/Permissions.php` is the single source of truth. Permissions are `<module>.<ability>` (`view|create|update|delete`) plus extras (`ip_addresses.ping`, `tools.network_calculator`). `RolesAndPermissionsSeeder` is idempotent: it creates missing permissions, re-syncs `Administrador` to *all* permissions, and only adds defaults to other roles (`Técnico`, `Consulta`) without removing grants made in the panel. There is deliberately **no `Gate::before` super-admin bypass**, so policy rules (can't delete yourself, `Administrador` role can't be edited or deleted) apply to admins too.
- To add a module: add it to `Permissions::MODULES`, create `XPolicy extends ModulePolicy` (returns the module key). The seeder runs on deploy; locally re-run it. App model policies are auto-discovered; Spatie's `Role` is registered manually in `AppServiceProvider`.
- Panel access requires at least one role (`User::canAccessPanel`). Custom pages and widgets check permissions in `canAccess()` / `canView()`.

**IP management**: `app/Support/Network/Subnet.php` is a pure, immutable IPv4 calculator (unsigned 32-bit ints). Everything network-related goes through it: form validation, the calculator page, the models.
- `Network` saves the real network address even if a host IP is typed. It owns `generateAddresses()` (one row per usable host, gateway as `Reserved`, max /20), `nextAvailableAddress()` (treats addresses without rows as free) and `usage()`. Address/prefix are locked in the form once IP rows exist.
- `IpAddress` keeps `address_long` in sync on save (use it for ordering/range queries, never sort the string). Setting `equipment_id` forces status `Assigned`; `release()` clears it.
- `Pinger` shells out to Linux `ping` through `Process::pool` (64 concurrent). `NetworkScanner` pings a whole network (max /22) and reports *undocumented* hosts: they answer but are marked available, which suggests an IP conflict. In tests, fake it with `Process::fake()`.

**GLPI import**: `app/Support/Import/GlpiInventoryImporter.php` imports GLPI's Spanish "Computadoras" CSV export (BOM, `;`, CRLF; Windows-1252 is converted). In CAPDAM's export the **`UUID` column holds the IP address**; `Ubicación` maps to `equipment.site` (Sede). Equipment is matched by serial (`S/N` and similar count as none), falling back to hostname, so re-imports update instead of duplicating. GLPI values overwrite only non-empty fields. New equipment gets the next `CAP-NNNNN` number (the factory uses `DEMO-` so demo data never shifts that sequence). An IP outside every registered network creates that network with the chosen prefix. An IP owned by another device is left alone with a warning. `preview()` runs the same code in a rolled-back transaction, so preview and import can't drift. Both entry points use it: the `ImportGlpiAction` wizard on the Equipos list and `php artisan inventory:import-glpi <file> [--dry-run] [--prefix=24]`. The test fixture `tests/Fixtures/glpi_inventory.csv` is synthetic; never commit real exports (they contain employee names).

**Tickets**: anyone can report at `/` through `App\Filament\Public\Pages\ReportIssue`. It's a `SimplePage` registered as a route by `PublicPanelProvider` (panel path `''`, no auth), so it uses Filament's prebuilt CSS. The reporter never sets urgency: `priority` is null until a technician classifies it. `TicketTopic::category()` decides the category (the model sets it on save; the form only uses category to filter topics). Ticket model hooks: folio `TK-NNNNN` from the id after insert; the typed `equipment_reference` is auto-linked to inventory by exact hostname / inventory number / serial, falling back to the reporter's full name equal to exactly one PC's `assigned_to` (Responsable; ambiguous names link nothing); `taken_at` and `resolved_at` follow assignment and status. Status defaults are set in `saving`, because it runs before `creating`. `NewTicketNotifier` sends Filament database notifications to every user with `tickets.update` (admin panel polls every 30s). Spam protection: per-IP rate limit (`ReportIssue::RATE_LIMIT`) plus a `website` honeypot field. Org structure is **Dirección (`Directorate`) > Departamento (`Department`)**. `OrganizationFields::make()` is shared by the public and staff ticket forms: free text (`directorate_name`, `area_name`) while the Direcciones catalog is empty, otherwise a Dirección select plus a Departamento select filtered to it (validated to belong to it), with `area_name` as fallback for an unlisted departamento. Choosing a department fills `directorate_id` in the model. History: `Equipment::tickets()` feeds the PC page's `TicketsRelationManager` (read-only) and the Equipos ticket-count column. The tickets table search also matches the linked PC's Responsable, hostname, inventory number and serial. Take / classify / resolve actions live in `TicketActions` (list and view page). Folio-based tests must use the real id, since MySQL doesn't reset auto-increment between tests.

**Filament layout**: resources live in `app/Filament/Resources/<Plural>/` with separate `Schemas/*Form|*Infolist` and `Tables/*Table` classes. Spanish slugs (`equipos`, `redes`, `ips`, ...), navigation groups `Soporte`, `Inventario`, `Red`, `Organización` (Direcciones, Departamentos), `Administración`. IP row actions (assign / release / ping / bulk ping) live in `IpAddressActions` and are shared by `IpAddressResource` and the network's `IpAddressesRelationManager` (which overrides `isReadOnly()` so it is editable on the View page). `IpAddressesTable::configure()` and `IpAddressForm::configure()` take flags so the relation manager can reuse them. `RoleForm`'s permission CheckboxList syncs the pivot directly, so role pages flush Spatie's permission cache in `afterCreate` / `afterSave`.

**Tests**: `Tests\TestCase::actingAsRole($role)` seeds roles and logs in a user. Filament UI is tested with `Livewire::test(...)->fillForm()/callTableAction()`.
