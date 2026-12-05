# КардиоКП

Справочник клинических протоколов МЗ РК по кардиологии и нормативных правовых актов для врачей.
Протоколы собираются с сайтов-источников автоматически, вручную ничего не загружается.

**Стек:** Laravel 13 · PHP 8.4 · PostgreSQL 17 · Redis · Meilisearch · Docker.

## Этапы

| # | Что | Статус |
|---|-----|--------|
| 1 | Docker-окружение, схема БД, модели, справочники | ✅ |
| 2 | Сборщики: kazcts.kz, endovascular.kz, emdel.kz; версии протоколов | ⏳ |
| 3 | Поиск (Meilisearch, синонимы, фильтры) | |
| 4 | Вёрстка страниц по дизайну, PWA | |
| 5 | Калькуляторы и раздел НПА (Әділет) | |
| 6 | Мониторинг сборов (Filament), оповещения, деплой | |

## Запуск в WSL

Нужны Docker и (по желанию) `make`: `sudo apt install make`.

### С make

```bash
make install   # .env, сборка образа, composer install, ключ, миграции и справочники
```

Откройте http://localhost:8080. Это временная страница статуса: все сервисы должны быть «OK».

### Без make

```bash
cp .env.example .env
docker compose build app
docker compose up -d app nginx postgres redis
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose up -d
```

> Если ваш UID в WSL не 1000 (проверить: `id -u`), запускайте сборку так:
> `UID=$(id -u) GID=$(id -g) docker compose build app`

## Повседневные команды

| Что | make | без make |
|---|---|---|
| Запустить | `make up` | `docker compose up -d` |
| Остановить | `make down` | `docker compose down` |
| Тесты | `make test` | `docker compose exec app php artisan test` |
| Новые миграции | `make migrate` | `docker compose exec app php artisan migrate` |
| База с нуля | `make fresh` | `docker compose exec app php artisan migrate:fresh --seed` |
| Консоль в контейнере | `make shell` | `docker compose exec app bash` |
| Логи очереди | `make logs` | `docker compose logs -f queue scheduler` |

После изменения кода, который выполняется в фоне (сборщики), перезапустите очередь: `make restart`.

## Сервисы

| Сервис | Адрес снаружи | Зачем |
|---|---|---|
| nginx | http://localhost:8080 | сайт |
| postgres | localhost:54320 (cardio / secret) | база данных |
| meilisearch | http://localhost:7700 | поиск (этап 3) |
| redis | только внутри Docker | очереди и кэш |
| queue | — | фоновая обработка документов |
| scheduler | — | ежедневный запуск сбора |

## Устройство данных

- `sources` — сайты-источники. Справочник в `database/seeders/SourceSeeder.php`.
- `source_items` — каждая найденная на сайте ссылка: так видно, что документ изменился или пропал.
- `protocols` — карточка протокола (одна на протокол, даже если он есть на нескольких сайтах).
- `protocol_versions` — конкретные документы из источников; актуальная версия — `protocols.current_version_id`.
- `nosology_groups` — каталог нозологий с префиксами МКБ-10 для автоматической привязки.
- `icd_codes`, `legal_acts`, `search_synonyms`, `scrape_runs` — коды МКБ, НПА, словарь сокращений, журнал сборов.

Каталог нозологий и словарь сокращений (`NosologyGroupSeeder`, `SearchSynonymSeeder`) стоит один раз
показать практикующему кардиологу.
