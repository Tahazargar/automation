#!/usr/bin/env bash
# Dump the PostgreSQL database to a timestamped gzip file and prune old ones.
#
# Usage: bash scripts/backup-db.sh
# Cron example (daily at 03:30):
#   30 3 * * * cd /opt/crawler && bash scripts/backup-db.sh >> backups/backup.log 2>&1
set -euo pipefail

cd "$(dirname "$0")/.."

set -a
# shellcheck disable=SC1091
. ./.env
set +a

BACKUP_DIR="${BACKUP_DIR:-./backups}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
STAMP="$(date +%Y%m%d-%H%M%S)"
FILE="${BACKUP_DIR}/crawler-${STAMP}.sql.gz"

mkdir -p "$BACKUP_DIR"

echo "==> Dumping ${DB_DATABASE}"
docker compose -f docker-compose.yml exec -T postgres \
    pg_dump -U "$DB_USERNAME" -d "$DB_DATABASE" | gzip > "$FILE"

find "$BACKUP_DIR" -name 'crawler-*.sql.gz' -mtime +"$RETENTION_DAYS" -delete

echo "Backup written to ${FILE}"
