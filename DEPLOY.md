# Запуск КардиоКП на сервере

## Что купить

| Что | Параметры | Ориентир цены |
|---|---|---|
| VPS **в Казахстане** | Ubuntu 24.04, минимум 1–2 vCPU, 2 ГБ RAM, 25–30 ГБ SSD, публичный IPv4 (с запасом: 2 vCPU / 4 ГБ) | |
| Домен **.kz** | например `cardiokp.kz` | |

Сервер должен стоять в Казахстане: сайт с доменом .kz по правилам зоны обязан размещаться
на казахстанских IP-адресах. Домен лучше купить у того же провайдера, что и сервер.

## Первая установка (один раз)

1. В панели регистратора создайте DNS-записи `A`: `@` → IP сервера и `www` → IP сервера.
   Подождите, пока домен начнёт открываться (обычно 15 минут – несколько часов).
2. Зайдите на сервер: `ssh root@IP-сервера`.
3. Выполните:

```sh
curl -fsSL https://raw.githubusercontent.com/KasimkhanAydin/cardio/main/deploy/setup-server.sh -o setup.sh
sudo bash setup.sh cardiokp.kz      # ваш домен; без домена — просто: sudo bash setup.sh
```

Скрипт поставит Docker, брандмауэр, скачает код в `/opt/cardio`, сам сгенерирует пароли
в `.env`, соберёт и запустит сайт, включит ежедневную резервную копию базы.
HTTPS-сертификат Let's Encrypt выпускается и продлевается автоматически (Caddy).

4. Первый сбор протоколов (10–30 минут):

```sh
cd /opt/cardio && docker compose -f compose.prod.yaml exec queue php artisan cardio:scrape --sync
```

Дальше сбор идёт сам каждую ночь в 03:00 по Алматы (настройка `CARDIO_SCRAPE_AT`).

## Обновление после изменений в коде

```sh
sudo /opt/cardio/deploy/deploy.sh
```

Перед обновлением автоматически делается резервная копия базы.

## Полезное

```sh
cd /opt/cardio
docker compose -f compose.prod.yaml ps                 # состояние контейнеров
docker compose -f compose.prod.yaml logs -f --tail=100 # журналы
docker compose -f compose.prod.yaml exec app php artisan cardio:search-index   # перестроить поиск
ls backups/                                            # резервные копии базы
```

Восстановить базу из копии:

```sh
gunzip -c backups/db-ГГГГ-ММ-ДД_ЧЧММ.sql.gz | docker compose -f compose.prod.yaml exec -T postgres sh -c 'psql -U "$POSTGRES_USER" "$POSTGRES_DB"'
```

Оповещения о сбоях сбора в Telegram: впишите `CARDIO_ALERT_TELEGRAM_TOKEN` и
`CARDIO_ALERT_TELEGRAM_CHAT` в `/opt/cardio/.env`, затем `deploy/deploy.sh`.

## Если домен появился позже

В `/opt/cardio/.env` поменяйте:

```
APP_URL=https://cardiokp.kz
SITE_ADDRESS=cardiokp.kz
SESSION_SECURE_COOKIE=true
```

и выполните `docker compose -f compose.prod.yaml up -d`.
