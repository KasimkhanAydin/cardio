# КардиоКП

Справочник клинических протоколов МЗ РК по кардиологии и нормативных правовых актов для врачей.
Протоколы собираются с сайтов-источников автоматически, вручную ничего не загружается.

**Стек:** Laravel 13 · PHP 8.4 · PostgreSQL 17 · Redis · Meilisearch · Docker.

## Этапы

| # | Что | Статус |
|---|-----|--------|
| 1 | Docker-окружение, схема БД, модели, справочники | ✅ |
| 4 | Страницы по дизайну, поиск по БД, калькуляторы, демо-данные | ✅ |
| 2 | Сборщики: kazcts.kz, endovascular.kz, emdel.kz; версии протоколов | ⏳ |
| 3 | Поиск в Meilisearch (сейчас — по базе данных с синонимами) | |
| 5 | Калькуляторы и раздел НПА (Әділет) | |
| 6 | Мониторинг сборов (Filament), оповещения, деплой | |

## Запуск в WSL

Нужны Docker и (по желанию) `make`: `sudo apt install make`.

### С make

```bash
make install   # .env, сборка образа, composer install, ключ, миграции и справочники
```

Откройте http://localhost:8080. Пока сборщики не подключены, протоколов в базе нет — добавьте демо-данные:

```bash
make demo          # 17 демо-протоколов и 5 НПА, на сайте появится плашка «Демо-данные»
make demo-remove   # удалить их
```

Состояние сервисов — на http://localhost:8080/status.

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
| Образцы страниц источников | `make samples` | `docker compose exec app php artisan cardio:fetch-samples` |
| Демо-данные | `make demo` / `make demo-remove` | `docker compose exec app php artisan cardio:demo [--remove]` |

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

## Страницы

| Адрес | Что |
|---|---|
| `/` | Главная: поиск, нозологии, обновления, калькуляторы |
| `/search?q=ФП` | Поиск: сокращения, коды МКБ-10 (в т. ч. с казахской «І»), фильтры, вкладка НПА |
| `/catalog` | Каталог по нозологиям |
| `/protocols/{slug}` | Протокол: статус, МКБ, источник, оглавление, история версий |
| `/npa` | Нормативные правовые акты |
| `/calculators/{cha2ds2-vasc,has-bled,ckd-epi}` | Калькуляторы (GRACE — позже) |
| `/updates` | Лента изменений за 30 дней |
| `/favorites` | Избранное (хранится в браузере) |
| `/more`, `/sources`, `/about`, `/disclaimer` | Меню «Ещё» и информационные страницы |
| `/status` | Техническая страница: сервисы и справочники |

Вёрстка — Blade + обычный CSS (`public/css/app.css`) и JS (`public/js/app.js`) без сборки:
токены цветов, шрифт Golos Text, светлая и тёмная темы взяты из дизайна.

## Устройство данных

- `sources` — сайты-источники. Справочник в `database/seeders/SourceSeeder.php`.
- `source_items` — каждая найденная на сайте ссылка: так видно, что документ изменился или пропал.
- `protocols` — карточка протокола (одна на протокол, даже если он есть на нескольких сайтах).
- `protocol_versions` — конкретные документы из источников; актуальная версия — `protocols.current_version_id`.
- `nosology_groups` — каталог нозологий с префиксами МКБ-10 для автоматической привязки.
- `icd_codes`, `legal_acts`, `search_synonyms`, `scrape_runs` — коды МКБ, НПА, словарь сокращений, журнал сборов.

Каталог нозологий и словарь сокращений (`NosologyGroupSeeder`, `SearchSynonymSeeder`) стоит один раз
показать практикующему кардиологу.
