#!/usr/bin/env bash
# Резервная копия базы данных: backups/db-ГГГГ-ММ-ДД_ЧЧММ.sql.gz, хранятся 14 дней.
set -euo pipefail
cd "$(dirname "$0")/.."
mkdir -p backups
FILE="backups/db-$(date +%F_%H%M).sql.gz"
docker compose -f compose.prod.yaml exec -T postgres sh -c 'pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB"' | gzip > "$FILE"
find backups -name 'db-*.sql.gz' -mtime +14 -delete
echo "$(date '+%F %T') резервная копия: $FILE ($(du -h "$FILE" | cut -f1))"
