# NABA RESTO — commandes d'automatisation.
# Documentation : README.md et docs/TESTING.md.
#
# Les commandes s'exécutent sur la machine locale. Pour les exécuter dans le
# conteneur applicatif Docker, ajouter DOCKER=1 (ex. : make test DOCKER=1).
# Pour forcer les services système au lieu de Docker : LOCAL=1 (make up LOCAL=1).

SHELL := /usr/bin/env bash
.SHELLFLAGS := -euo pipefail -c
.DEFAULT_GOAL := help

ifeq ($(DOCKER),1)
RUN := docker compose exec -T app
else
RUN :=
endif

PHP      := $(RUN) php
ARTISAN  := $(PHP) artisan
COMPOSER := $(RUN) composer
NPM      := $(RUN) npm
NPX      := $(RUN) npx

.PHONY: help setup up down dev migrate seed test test-backend test-frontend test-e2e \
        lint format typecheck analyse quality build verify verify-fast verify-backend \
        verify-frontend verify-e2e report doctor check-migrations browser

help: ## Affiche cette aide
	@grep -E '^[a-zA-Z0-9_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-18s\033[0m %s\n", $$1, $$2}'

setup: ## Installe les dépendances, prépare .env, la base et le build
	$(COMPOSER) install --no-interaction --prefer-dist
	$(NPM) ci
	@[ -f .env ] || cp .env.example .env
	@grep -qE '^APP_KEY=.+' .env || $(ARTISAN) key:generate --ansi
	@if [ "$(DOCKER)" != "1" ]; then ./scripts/services.sh start; fi
	$(ARTISAN) migrate --force --no-interaction
	$(NPM) run build

up: ## Démarre PostgreSQL et Redis (Docker, ou services locaux avec LOCAL=1)
	./scripts/services.sh start

down: ## Arrête PostgreSQL et Redis
	./scripts/services.sh stop

dev: ## Lance le serveur Laravel, la file d'attente et Vite (rechargement à chaud)
	$(NPX) concurrently -k -n http,queue,vite -c green,blue,magenta \
		"php artisan serve --host=0.0.0.0 --port=8000" \
		"php artisan queue:listen --tries=1" \
		"npm run dev"

migrate: ## Applique les migrations
	$(ARTISAN) migrate --no-interaction

seed: ## Alimente la base avec les données de démonstration
	$(ARTISAN) db:seed --no-interaction

test: test-backend test-frontend ## Tests backend et frontend

test-backend: ## Tests Pest (base PostgreSQL restogest_test)
	$(ARTISAN) config:clear --ansi
	$(PHP) vendor/bin/pest --colors=always

test-frontend: ## Tests Vitest
	$(NPM) run test

test-e2e: ## Tests navigateur Playwright (desktop, tablette, mobile)
	$(NPM) run build
	$(NPM) run test:e2e

lint: ## Contrôle du style et des conventions (Pint, ESLint, Prettier)
	$(PHP) vendor/bin/pint --test
	$(NPX) eslint . --max-warnings=0 --cache --cache-location storage/framework/cache/eslint
	$(NPM) run format:check

format: ## Formate automatiquement le code (Pint, Prettier, ESLint --fix)
	$(PHP) vendor/bin/pint
	$(NPM) run format
	$(NPX) eslint . --fix

typecheck: ## Vérification TypeScript (vue-tsc)
	$(NPM) run typecheck

analyse: ## Analyse statique PHP (PHPStan + Larastan)
	$(PHP) vendor/bin/phpstan analyse --memory-limit=1G --no-progress

build: ## Compilation de production des assets
	$(NPM) run build

check-migrations: ## Vérifie fresh / rollback / migrate sur la base de test
	./scripts/check-migrations.sh

quality: lint typecheck analyse ## Contrôles statiques (style, types, analyse PHP)

browser: ## Détecte et lance réellement le navigateur utilisé par Playwright
	node scripts/browser.mjs

# --- Boucle rapide : après chaque modification ---------------------------------
verify-fast: ## Vérifie uniquement ce qui concerne les fichiers modifiés (BASE=HEAD)
	./scripts/verify-fast.sh

# --- Boucle intermédiaire : après une fonctionnalité ---------------------------
verify-backend: ## Pint, PHPStan, migrations (base test), Pest
	$(PHP) vendor/bin/pint --test
	$(PHP) vendor/bin/phpstan analyse --memory-limit=1G --no-progress
	./scripts/check-migrations.sh
	$(PHP) vendor/bin/pest --parallel --colors=always

verify-frontend: ## ESLint, Prettier, vue-tsc, Vitest, build
	$(NPX) eslint . --max-warnings=0 --cache --cache-location storage/framework/cache/eslint
	$(NPM) run format:check
	$(NPM) run typecheck
	$(NPM) run test
	$(NPM) run build

verify-e2e: browser ## Build puis tests Playwright (desktop, tablette, mobile)
	$(NPM) run build
	$(NPM) run test:e2e

# --- Boucle complète : avant validation d'un lot -------------------------------
verify: ## Vérification complète, arrêt au premier échec (backend et frontend en parallèle)
	$(COMPOSER) validate --strict --no-check-publish
	$(MAKE) --no-print-directory -j2 --output-sync=target verify-backend verify-frontend
	$(NPM) run test:e2e
	$(COMPOSER) audit --no-interaction
	$(NPM) audit --omit=dev --audit-level=high
	@echo "✔ make verify : toutes les vérifications ont réussi."

report: ## Exécute toutes les vérifications et produit un rapport consolidé (storage/reports)
	./scripts/report.sh

doctor: ## Diagnostic de l'environnement (outils, versions, services, configuration)
	./scripts/doctor.sh
