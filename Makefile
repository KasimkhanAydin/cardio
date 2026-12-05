# Короткие команды для WSL. Нужен make: sudo apt install make
# Без make можно выполнять те же команды из README напрямую.

UID := $(shell id -u)
GID := $(shell id -g)
DC  := UID=$(UID) GID=$(GID) docker compose
APP := $(DC) exec app

.PHONY: up down build restart install migrate fresh test shell logs demo demo-remove samples scrape search-index

up:          ## Запустить все контейнеры
	$(DC) up -d

down:        ## Остановить контейнеры
	$(DC) down

build:       ## Пересобрать образ PHP
	$(DC) build app

restart:     ## Перезапустить очередь и планировщик (после изменений кода)
	$(DC) restart queue scheduler

install:     ## Первая установка: .env, зависимости, ключ, база
	@if [ ! -f .env ] || ! grep -q '^DB_CONNECTION=pgsql' .env; then \
		[ -f .env ] && cp .env .env.backup; \
		cp .env.example .env; \
		echo ".env создан из .env.example"; \
	fi
	$(DC) build app
	$(DC) up -d app nginx postgres redis
	$(APP) composer install
	$(APP) php artisan key:generate
	$(APP) php artisan migrate --seed --force
	$(DC) up -d
	-$(APP) php artisan cardio:search-index

migrate:     ## Применить новые миграции
	$(APP) php artisan migrate

fresh:       ## Пересоздать базу с нуля и заполнить справочники
	$(APP) php artisan migrate:fresh --seed

demo:        ## Добавить демо-протоколы (пока сборщики не подключены)
	$(APP) php artisan cardio:demo

demo-remove: ## Удалить демо-протоколы
	$(APP) php artisan cardio:demo --remove

search-index: ## Пересобрать поисковый индекс Meilisearch
	$(APP) php artisan cardio:search-index

scrape:      ## Собрать протоколы со всех источников сейчас (с выводом хода работы)
	$(APP) php artisan cardio:scrape --sync

samples:     ## Скачать образцы страниц источников в samples/ (для этапа 2)
	$(APP) php artisan cardio:fetch-samples

test:        ## Запустить тесты
	$(APP) php artisan test

shell:       ## Консоль внутри контейнера
	$(APP) bash

logs:        ## Логи очереди и планировщика
	$(DC) logs -f --tail=100 queue scheduler
