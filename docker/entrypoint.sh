#!/bin/sh
set -e

# Named volumes can come up owned by root.
chown -R www-data:www-data storage bootstrap/cache

if [ -z "$APP_KEY" ] && ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
    echo "APP_KEY no está configurada en .env (php artisan key:generate --show)" >&2
    exit 1
fi

php artisan migrate --force
# Idempotent: adds permissions introduced by new modules, keeps grants made in the panel.
php artisan db:seed --class=RolesAndPermissionsSeeder --force
php artisan optimize
php artisan filament:optimize

exec "$@"
