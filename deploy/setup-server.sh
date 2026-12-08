#!/usr/bin/env bash
# Первая установка КардиоКП на чистый сервер Ubuntu 22.04/24.04.
# Запуск (под root или через sudo):
#   curl -fsSL https://raw.githubusercontent.com/KasimkhanAydin/cardio/main/deploy/setup-server.sh -o setup.sh
#   sudo bash setup.sh            # сайт по IP
#   sudo bash setup.sh cardio.kz  # сайт по домену с HTTPS (домен уже должен указывать на этот сервер)
set -euo pipefail

DOMAIN="${1:-}"
REPO="${CARDIO_REPO:-https://github.com/KasimkhanAydin/cardio.git}"
DIR="${CARDIO_DIR:-/opt/cardio}"

if [ "$(id -u)" -ne 0 ]; then echo "Запустите через sudo"; exit 1; fi

echo "== 1/6 Системные пакеты и брандмауэр"
apt-get update -y
apt-get install -y ca-certificates curl git ufw openssl
ufw allow OpenSSH
ufw allow 80/tcp
ufw allow 443/tcp
ufw allow 443/udp
ufw --force enable

# На маленьком сервере (меньше 3 ГБ памяти) добавляем файл подкачки 2 ГБ — страховка от нехватки памяти
# при сборке образа и распознавании сканов.
MEM_MB=$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)
if [ "$MEM_MB" -lt 3000 ] && ! swapon --show | grep -q .; then
    echo "   Памяти ${MEM_MB} МБ — создаю подкачку 2 ГБ"
    fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
    grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
    sysctl -w vm.swappiness=10 >/dev/null && echo 'vm.swappiness=10' > /etc/sysctl.d/99-cardio.conf
fi

echo "== 2/6 Docker"
if ! command -v docker >/dev/null; then
    install -m 0755 -d /etc/apt/keyrings
    curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
    chmod a+r /etc/apt/keyrings/docker.asc
    echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "$VERSION_CODENAME") stable" \
        > /etc/apt/sources.list.d/docker.list
    apt-get update -y
    apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
fi
systemctl enable --now docker

echo "== 3/6 Код"
if [ -d "$DIR/.git" ]; then
    git -C "$DIR" pull --ff-only
else
    git clone "$REPO" "$DIR"
fi
cd "$DIR"

echo "== 4/6 Настройки (.env)"
if [ ! -f .env ]; then
    cp .env.production.example .env
    sed -i "s|^APP_KEY=.*|APP_KEY=base64:$(openssl rand -base64 32)|" .env
    sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=$(openssl rand -hex 24)|" .env
    sed -i "s|^MEILISEARCH_KEY=.*|MEILISEARCH_KEY=$(openssl rand -hex 24)|" .env
    if [ -n "$DOMAIN" ]; then
        sed -i "s|^APP_URL=.*|APP_URL=https://$DOMAIN|" .env
        sed -i "s|^SITE_ADDRESS=.*|SITE_ADDRESS=$DOMAIN|" .env
        sed -i "s|^SESSION_SECURE_COOKIE=.*|SESSION_SECURE_COOKIE=true|" .env
    else
        IP="$(curl -fsS https://api.ipify.org || hostname -I | awk '{print $1}')"
        sed -i "s|^APP_URL=.*|APP_URL=http://$IP|" .env
    fi
    chmod 600 .env
    echo "   .env создан, пароли сгенерированы."
else
    echo "   .env уже есть — не трогаю."
fi

echo "== 5/6 Сборка и запуск (5–10 минут)"
docker compose -f compose.prod.yaml up -d --build

echo "== 6/6 Ежедневная резервная копия базы (04:30)"
chmod +x deploy/*.sh
( crontab -l 2>/dev/null | grep -v 'cardio/deploy/backup.sh'; echo "30 4 * * * $DIR/deploy/backup.sh >> /var/log/cardio-backup.log 2>&1" ) | crontab -

echo
echo "Готово. Через минуту откройте: $(grep '^APP_URL=' .env | cut -d= -f2)"
echo "Первый сбор протоколов (10–30 минут):"
echo "  cd $DIR && docker compose -f compose.prod.yaml exec queue php artisan cardio:scrape --sync"
