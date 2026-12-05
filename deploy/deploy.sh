#!/usr/bin/env bash
# Обновление сайта до последней версии из GitHub (main). Запуск на сервере:
#   sudo /opt/cardio/deploy/deploy.sh
set -euo pipefail
cd "$(dirname "$0")/.."

echo "== Код"
git pull --ff-only

echo "== Резервная копия базы перед обновлением"
./deploy/backup.sh

echo "== Сборка и перезапуск"
docker compose -f compose.prod.yaml up -d --build --remove-orphans
docker compose -f compose.prod.yaml exec -T app php artisan cardio:search-index || true
docker image prune -f >/dev/null

echo "Готово: $(git log --oneline -1)"
