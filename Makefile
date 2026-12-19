# Every command runs inside Docker — no local PHP/Composer/Node needed.
# Run `make help` to list targets.

COMPOSE ?= $(shell docker compose version >/dev/null 2>&1 && echo "docker compose" || echo "docker-compose")
export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

RUN := $(COMPOSE) run --rm --no-deps app

.DEFAULT_GOAL := help
.PHONY: help build setup up preview down restart logs shell artisan test test-php test-js lint fix e2e lighthouse size fresh backup hash-password

help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-14s\033[0m %s\n", $$1, $$2}'

build: ## Build the Docker image
	$(COMPOSE) build app

setup: build ## First-time setup: dependencies, .env, database, seed data, assets
	$(RUN) composer install --no-interaction
	$(RUN) sh -c '[ -f .env ] || cp .env.example .env'
	$(RUN) sh -c 'grep -q "^APP_KEY=base64" .env || php artisan key:generate'
	$(RUN) sh -c 'mkdir -p database/backups && touch database/database.sqlite'
	$(RUN) php artisan migrate --seed --force
	$(RUN) npm ci --no-audit --no-fund
	$(RUN) npm run build
	@echo "\n✅ Setup done. Run 'make up' and open http://localhost:8000"

up: ## Start the app with Vite hot reload (http://localhost:8000)
	$(COMPOSE) --profile dev up -d app vite
	@echo "Public page: http://localhost:8000   Admin: http://localhost:8000/admin"

preview: ## Build assets and serve without Vite (use this for phones on your Wi-Fi)
	-$(COMPOSE) --profile dev stop vite
	$(RUN) sh -c 'rm -f public/hot && npm run build'
	$(COMPOSE) up -d app
	@echo "Open http://<your-computer-LAN-IP>:8000 on your phone"

down: ## Stop all containers
	$(COMPOSE) --profile dev --profile e2e down

restart: down up ## Restart containers

logs: ## Follow container logs
	$(COMPOSE) --profile dev logs -f

shell: ## Open a shell in the app container
	$(RUN) bash

artisan: ## Run an artisan command: make artisan cmd="route:list"
	$(RUN) php artisan $(cmd)

test: test-php test-js ## Run all unit and feature tests

test-php: ## Run Pest tests
	$(RUN) vendor/bin/pest $(args)

test-js: ## Run Vitest tests
	$(RUN) npm run test

lint: ## Run every linter and type checker (same as CI)
	$(RUN) vendor/bin/pint --test
	$(RUN) vendor/bin/phpstan analyse --memory-limit=1G --no-progress
	$(RUN) npm run lint
	$(RUN) npm run format:check
	$(RUN) npm run typecheck

fix: ## Auto-fix formatting (Pint, ESLint, Prettier)
	$(RUN) vendor/bin/pint
	$(RUN) npm run lint:fix
	$(RUN) npm run format

e2e: ## Run Playwright (320px + desktop) against an isolated, freshly seeded app on :8001
	$(RUN) npm run build
	$(COMPOSE) --profile e2e up -d --force-recreate --wait app-e2e
	$(COMPOSE) --profile e2e run --rm e2e sh -c 'npx playwright test $(args)'

lighthouse: ## Lighthouse CI (mobile) on the e2e app: Performance & Accessibility >= 95
	$(COMPOSE) --profile e2e up -d --wait app-e2e
	$(COMPOSE) --profile e2e run --rm e2e sh -c 'CHROME_PATH=$$(ls -d /ms-playwright/chromium-*/chrome-linux*/chrome | head -1) npx --yes @lhci/cli@0.15 autorun'

size: ## Check the public page bundle-size budget
	$(RUN) sh -c 'npm run build && npm run check:size'

fresh: ## Reset the database and load seed data (deletes all data!)
	$(RUN) php artisan migrate:fresh --seed --force

backup: ## Copy the SQLite database to database/backups/
	$(RUN) sh -c 'mkdir -p database/backups && sqlite3 database/database.sqlite ".backup database/backups/pantry-$$(date +%Y%m%d-%H%M%S).sqlite" && ls -1 database/backups | tail -1'

hash-password: ## Create a password hash for ADMIN_PASSWORD_HASH in .env
	$(COMPOSE) run --rm --no-deps -it app php artisan admin:hash-password
