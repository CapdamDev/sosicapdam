#!/bin/bash
# Tags a new version (run on your machine, not on the server):
#   docker/release.sh 1.7.0
# Requires a "## [1.7.0] - YYYY-MM-DD" entry at the top of CHANGELOG.md,
# committed on main. Creates the annotated tag v1.7.0 and pushes it.
set -euo pipefail
cd "$(dirname "$0")/.."

VERSION="${1:?Uso: docker/release.sh X.Y.Z}"
[[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "La versión debe ser X.Y.Z" >&2; exit 1; }

[ "$(git branch --show-current)" = main ] || { echo "Cambia a main primero" >&2; exit 1; }
git diff --quiet && git diff --cached --quiet || { echo "Hay cambios sin commit" >&2; exit 1; }
LATEST=$(grep -m1 -oP '^## \[\K[0-9.]+' CHANGELOG.md)
[ "$LATEST" = "$VERSION" ] || { echo "La primera entrada de CHANGELOG.md es $LATEST, no $VERSION" >&2; exit 1; }
git rev-parse -q --verify "refs/tags/v$VERSION" >/dev/null && { echo "La etiqueta v$VERSION ya existe" >&2; exit 1; }

git tag -a "v$VERSION" -m "v$VERSION"
git push --quiet origin main "v$VERSION"
echo "Etiqueta v$VERSION publicada. En el servidor: /var/www/sosicapdam/docker/deploy.sh"
