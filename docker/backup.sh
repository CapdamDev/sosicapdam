#!/bin/bash
# Nightly MySQL backup of the production stack. Run from cron:
#   0 2 * * * /var/www/sosicapdam/docker/backup.sh >> $HOME/backups/sosicapdam/backup.log 2>&1
# Keeps KEEP_DAYS days of gzipped dumps in BACKUP_DIR.
set -euo pipefail

export PATH=/usr/local/bin:/usr/bin:/bin
APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
BACKUP_DIR="${BACKUP_DIR:-$HOME/backups/sosicapdam}"
KEEP_DAYS="${KEEP_DAYS:-30}"
FILE="$BACKUP_DIR/sosicapdam-$(date +%F_%H%M).sql.gz"

mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"
cd "$APP_DIR"

# MYSQL_PWD avoids putting the password on the command line.
if docker compose -f docker-compose.prod.yml exec -T db sh -c \
    'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -u root --single-transaction --routines --triggers --databases "$MYSQL_DATABASE"' \
    | gzip > "$FILE" && gzip -t "$FILE" && [ "$(zcat "$FILE" | head -c 1000 | wc -c)" -ge 1000 ]; then
    chmod 600 "$FILE"
    find "$BACKUP_DIR" -name 'sosicapdam-*.sql.gz' -mtime +"$KEEP_DAYS" -delete
    echo "$(date '+%F %T') OK $FILE ($(du -h "$FILE" | cut -f1))"
else
    rm -f "$FILE"
    echo "$(date '+%F %T') ERROR: backup failed" >&2
    exit 1
fi
