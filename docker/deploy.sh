#!/bin/bash
# Updates production: backup, update the code, rebuild, wait until healthy.
# Run on the server:
#   /var/www/sosicapdam/docker/deploy.sh            # latest main
#   /var/www/sosicapdam/docker/deploy.sh v1.6.0     # a specific version (tag), e.g. to go back
#   /var/www/sosicapdam/docker/deploy.sh --force    # rebuild even if the code didn't change
# The container runs migrations and the roles seeder on start (docker/entrypoint.sh).
set -euo pipefail

export PATH=/usr/local/bin:/usr/bin:/bin
APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
LOG="${BACKUP_DIR:-$HOME/backups/sosicapdam}/deploy.log"
COMPOSE=(docker compose -f docker-compose.prod.yml)
cd "$APP_DIR"

REF=""
FORCE=0
for arg in "$@"; do
    case "$arg" in
        --force) FORCE=1 ;;
        -h|--help) sed -n '2,8p' "$0"; exit 0 ;;
        *) REF="$arg" ;;
    esac
done

say() { echo "==> $*"; }
fail() { echo "ERROR: $*" >&2; echo "$(date '+%F %T') ERROR $*" >> "$LOG"; exit 1; }
version_of() { git show "$1:CHANGELOG.md" 2>/dev/null | grep -m1 -oP '^## \[\K[0-9.]+' || echo '?'; }

mkdir -p "$(dirname "$LOG")"

# Edits made directly on the server would be lost or block the update.
if ! git diff --quiet || ! git diff --cached --quiet; then
    git status --short
    fail "hay cambios locales en $APP_DIR; guárdalos o descártalos antes de actualizar"
fi

PREVIOUS=$(git rev-parse --short HEAD)
say "Instalada: v$(version_of HEAD) ($PREVIOUS)"

say "Descargando cambios"
git fetch --quiet --tags origin
TARGET_REF="${REF:-origin/main}"
TARGET=$(git rev-parse --short --verify --quiet "$TARGET_REF^{commit}") || fail "no existe la versión o commit '$TARGET_REF'"
VERSION="v$(version_of "$TARGET")"

if [ "$TARGET" = "$PREVIOUS" ] && [ "$FORCE" = 0 ]; then
    say "Ya está en $VERSION ($TARGET). Nada que hacer (usa --force para reconstruir)."
    exit 0
fi

say "Actualizando a $VERSION ($TARGET)"
git --no-pager log --oneline "$PREVIOUS..$TARGET" 2>/dev/null | sed 's/^/    /' || true

# Backup before touching anything: if it fails, nothing changed.
say "Respaldo de la base de datos"
"$APP_DIR/docker/backup.sh" || fail "falló el respaldo; no se actualizó nada"

if [ -n "$REF" ]; then
    git checkout --quiet --detach "$TARGET"
else
    git checkout --quiet main
    git merge --quiet --ff-only origin/main || fail "main del servidor no avanza en línea recta con origin/main"
fi

export APP_COMMIT="$TARGET"

# Build while the old container keeps serving; downtime is only the restart.
say "Construyendo la imagen"
"${COMPOSE[@]}" build app

say "Reiniciando la aplicación"
STARTED=$(date -u +%Y-%m-%dT%H:%M:%SZ)
"${COMPOSE[@]}" up -d

PORT=$(grep -m1 '^APP_PORT=' .env 2>/dev/null | cut -d= -f2 || true)
PORT=${PORT:-8092}
say "Esperando a que responda en 127.0.0.1:$PORT"
for _ in $(seq 1 60); do
    if [ "$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:$PORT/up")" = 200 ]; then
        "${COMPOSE[@]}" logs --since "$STARTED" app 2>&1 | grep -E 'DONE|FAIL|ERROR' | grep -v 'Seeder' | sed 's/^[^|]*| */    /' || true
        say "Listo: $VERSION ($APP_COMMIT) en producción"
        echo "$(date '+%F %T') OK $PREVIOUS -> $APP_COMMIT $VERSION" >> "$LOG"
        exit 0
    fi
    sleep 3
done

"${COMPOSE[@]}" logs --tail 40 app
cat >&2 <<MSG

La aplicación no respondió en 3 minutos. Últimas líneas del log arriba.
Para volver a la versión anterior:
  $APP_DIR/docker/deploy.sh $PREVIOUS
Si la actualización ya modificó la base de datos, restaura además el respaldo recién hecho
(ver "Restaurar un respaldo" en DEPLOY.md).
MSG
fail "no respondió tras actualizar a $APP_COMMIT (antes $PREVIOUS)"
