#!/bin/sh
# Запуск боевого контейнера. CONTAINER_ROLE: app (сайт) | queue | scheduler.
set -e

mkdir -p storage/app storage/framework/cache storage/framework/sessions storage/framework/views storage/logs

# Кэши настроек, маршрутов и шаблонов — по текущему .env.
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Миграции — только в контейнере сайта, чтобы не запускать их трижды одновременно.
if [ "${CONTAINER_ROLE:-app}" = "app" ]; then
    php artisan migrate --force
    php artisan db:seed --force   # справочники: источники, нозологии, синонимы (повторный запуск безопасен)
fi

exec "$@"
