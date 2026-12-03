SHELL := /bin/sh
COMPOSE := docker compose -f docker-compose.dev.yml
PROD_COMPOSE := docker compose -f docker-compose.yml

.PHONY: help up down restart build logs shell artisan migrate fresh test lint analyse format \
	prod-up prod-down prod-build prod-deploy prod-rollback prod-ssl prod-migrate prod-backup prod-logs prod-ps

help:
	@echo "Crawler platform - development commands"
	@echo ""
	@echo "  make up            Start the full dev stack (API, dashboard, DB, Redis)"
	@echo "  make down          Stop the stack"
	@echo "  make build         Rebuild the PHP images"
	@echo "  make logs          Follow logs from all services"
	@echo "  make shell         Open a shell inside the app container"
	@echo "  make artisan CMD=  Run an artisan command, e.g. make artisan CMD='route:list'"
	@echo "  make migrate       Run database migrations"
	@echo "  make fresh         Drop all tables and re-run migrations"
	@echo "  make test          Run the Pest suite"
	@echo "  make lint          Check code style with Pint"
	@echo "  make format        Fix code style with Pint"
	@echo "  make analyse       Run Larastan"
	@echo ""
	@echo "Production (docker-compose.yml):"
	@echo "  make prod-up       Build and start the production stack"
	@echo "  make prod-down     Stop the production stack"
	@echo "  make prod-build    Rebuild the production images"
	@echo "  make prod-deploy   Pull, build, migrate, restart (scripts/deploy.sh)"
	@echo "  make prod-rollback Roll back to the previous git revision"
	@echo "  make prod-ssl      Issue the first Let's Encrypt certificate"
	@echo "  make prod-migrate  Run migrations in the production app container"
	@echo "  make prod-backup   Dump the database to ./backups"
	@echo "  make prod-logs     Follow production logs"
	@echo "  make prod-ps       Show production container status"

up:
	$(COMPOSE) up -d

down:
	$(COMPOSE) down

restart: down up

build:
	$(COMPOSE) build

logs:
	$(COMPOSE) logs -f --tail=200

shell:
	$(COMPOSE) exec app sh

artisan:
	$(COMPOSE) exec app php artisan $(CMD)

migrate:
	$(COMPOSE) exec app php artisan migrate

fresh:
	$(COMPOSE) exec app php artisan migrate:fresh

test:
	$(COMPOSE) exec app php artisan test

lint:
	$(COMPOSE) exec app vendor/bin/pint --test

format:
	$(COMPOSE) exec app vendor/bin/pint

analyse:
	$(COMPOSE) exec app vendor/bin/phpstan analyse --memory-limit=1G

prod-up:
	$(PROD_COMPOSE) up -d --build

prod-down:
	$(PROD_COMPOSE) down

prod-build:
	$(PROD_COMPOSE) build

prod-deploy:
	bash scripts/deploy.sh

prod-rollback:
	bash scripts/rollback.sh $(REF)

prod-ssl:
	bash scripts/init-letsencrypt.sh

prod-migrate:
	$(PROD_COMPOSE) exec app php artisan migrate --force

prod-backup:
	bash scripts/backup-db.sh

prod-logs:
	bash scripts/logs.sh $(SERVICE)

prod-ps:
	$(PROD_COMPOSE) ps
