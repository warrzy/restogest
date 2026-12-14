#!/usr/bin/env bash
# Diagnostic de l'environnement RestoGest.
# Code de sortie : 0 si aucun problème bloquant, 1 sinon (les avertissements ne bloquent pas).
set -uo pipefail

cd "$(dirname "$0")/.."

errors=0
warnings=0
ok()   { printf '  \033[32m✔\033[0m %s\n' "$1"; }
warn() { printf '  \033[33m!\033[0m %s\n' "$1"; warnings=$((warnings + 1)); }
fail() { printf '  \033[31m✘\033[0m %s\n' "$1"; errors=$((errors + 1)); }

version_ge() { [ "$(printf '%s\n%s\n' "$2" "$1" | sort -V | head -1)" = "$2" ]; }

env_value() {
    [ -f .env ] || return 0
    grep -E "^$1=" .env | tail -1 | cut -d= -f2- | tr -d '"'
}

echo "Outils"
if command -v php >/dev/null; then
    v=$(php -r 'echo PHP_VERSION;')
    version_ge "$v" "8.3.0" && ok "PHP $v" || fail "PHP $v (8.3 minimum requis)"
    for ext in pdo_pgsql pgsql redis intl mbstring bcmath xml curl zip; do
        if php -m | grep -qi "^${ext}$"; then ok "extension PHP ${ext}";
        elif [ "$ext" = "redis" ] || [ "$ext" = "bcmath" ]; then warn "extension PHP ${ext} absente"
        else fail "extension PHP ${ext} absente"; fi
    done
else
    fail "PHP introuvable"
fi
command -v composer >/dev/null && ok "$(composer --version 2>/dev/null | head -1)" || fail "Composer introuvable"
if command -v node >/dev/null; then
    v=$(node -v | tr -d v)
    version_ge "$v" "22.12.0" && ok "Node.js $v" || fail "Node.js $v (22.12 minimum requis)"
else
    fail "Node.js introuvable"
fi
command -v npm >/dev/null && ok "npm $(npm -v)" || fail "npm introuvable"
command -v git >/dev/null && ok "$(git --version)" || fail "Git introuvable"
if command -v docker >/dev/null && docker info >/dev/null 2>&1; then
    ok "Docker $(docker version --format '{{.Server.Version}}' 2>/dev/null) (démon actif)"
else
    warn "Docker indisponible : utiliser les services locaux (make up LOCAL=1)"
fi

echo "Dépendances"
[ -f vendor/autoload.php ] && ok "vendor/ installé" || fail "vendor/ absent : lancer composer install"
[ -d node_modules ] && ok "node_modules/ installé" || fail "node_modules/ absent : lancer npm ci"
[ -f composer.lock ] && ok "composer.lock présent" || warn "composer.lock absent"
[ -f package-lock.json ] && ok "package-lock.json présent" || fail "package-lock.json absent"

echo "Configuration"
if [ -f .env ]; then
    ok ".env présent"
    [ -n "$(env_value APP_KEY)" ] && ok "APP_KEY défini" || fail "APP_KEY vide : lancer php artisan key:generate"
    [ "$(env_value DB_CONNECTION)" = "pgsql" ] && ok "DB_CONNECTION=pgsql" || warn "DB_CONNECTION n'est pas pgsql"
else
    fail ".env absent : copier .env.example"
fi
if git check-ignore -q .env 2>/dev/null; then ok ".env ignoré par Git"; else fail ".env n'est pas ignoré par Git"; fi

echo "Services"
DB_HOST=$(env_value DB_HOST); DB_HOST=${DB_HOST:-127.0.0.1}
DB_PORT=$(env_value DB_PORT); DB_PORT=${DB_PORT:-5432}
REDIS_HOST=$(env_value REDIS_HOST); REDIS_HOST=${REDIS_HOST:-127.0.0.1}
REDIS_PORT=$(env_value REDIS_PORT); REDIS_PORT=${REDIS_PORT:-6379}
if command -v pg_isready >/dev/null; then
    pg_isready -q -h "$DB_HOST" -p "$DB_PORT" && ok "PostgreSQL joignable ($DB_HOST:$DB_PORT)" \
        || fail "PostgreSQL injoignable ($DB_HOST:$DB_PORT) : make up"
else
    php -r "exit(@fsockopen('$DB_HOST', $DB_PORT) ? 0 : 1);" && ok "PostgreSQL joignable ($DB_HOST:$DB_PORT)" \
        || fail "PostgreSQL injoignable ($DB_HOST:$DB_PORT) : make up"
fi
php -r "exit(@fsockopen('$REDIS_HOST', $REDIS_PORT) ? 0 : 1);" 2>/dev/null && ok "Redis joignable ($REDIS_HOST:$REDIS_PORT)" \
    || fail "Redis injoignable ($REDIS_HOST:$REDIS_PORT) : make up"
if [ -f vendor/autoload.php ] && [ -f .env ]; then
    if php artisan migrate:status --no-ansi >/dev/null 2>&1; then
        pending=$(php artisan migrate:status --no-ansi 2>/dev/null | grep -c Pending || true)
        [ "$pending" = "0" ] && ok "Migrations à jour" || warn "$pending migration(s) en attente : make migrate"
    else
        fail "Connexion Laravel à la base impossible (php artisan migrate:status)"
    fi
fi

echo "Navigateur (tests E2E)"
if [ -n "${PLAYWRIGHT_CHROMIUM_EXECUTABLE:-}" ] && [ -x "${PLAYWRIGHT_CHROMIUM_EXECUTABLE}" ]; then
    ok "Chromium : $PLAYWRIGHT_CHROMIUM_EXECUTABLE"
elif ls "${PLAYWRIGHT_BROWSERS_PATH:-$HOME/.cache/ms-playwright}" 2>/dev/null | grep -q chromium; then
    ok "Navigateurs Playwright installés"
elif command -v google-chrome >/dev/null; then
    warn "Navigateur Playwright absent ; Chrome système utilisable (PLAYWRIGHT_CHROMIUM_EXECUTABLE=$(command -v google-chrome))"
else
    warn "Aucun navigateur pour Playwright : npx playwright install chromium"
fi

echo
if [ "$errors" -gt 0 ]; then
    echo "Diagnostic : $errors problème(s) bloquant(s), $warnings avertissement(s)."
    exit 1
fi
echo "Diagnostic : environnement opérationnel ($warnings avertissement(s))."
