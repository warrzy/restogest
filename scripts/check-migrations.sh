#!/usr/bin/env bash
# Vérifie que les migrations s'appliquent, s'annulent et se réappliquent
# proprement. S'exécute UNIQUEMENT sur la base de test (suffixe _test).
set -euo pipefail

cd "$(dirname "$0")/.."

export APP_ENV=testing
export DB_DATABASE="${TEST_DB_DATABASE:-restogest_test}"

case "$DB_DATABASE" in
    *_test) ;;
    *) echo "Refus : $DB_DATABASE n'est pas une base de test." >&2; exit 1 ;;
esac

echo "Migrations sur $DB_DATABASE : fresh → rollback complet → migrate"
php artisan migrate:fresh --force --no-interaction
php artisan migrate:reset --force --no-interaction
php artisan migrate --force --no-interaction
php artisan migrate:status --no-ansi
