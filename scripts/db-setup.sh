#!/usr/bin/env bash
# Crée (si absents) le rôle et les bases PostgreSQL locales de NABA RESTO :
#   - restogest       (développement)
#   - restogest_test  (tests automatisés, réinitialisée par les tests)
# Idempotent : ne supprime jamais de données.
#
# Variables : DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD, DB_DATABASE,
#             PG_SUPERUSER (défaut : postgres).
set -euo pipefail

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-5432}"
DB_USERNAME="${DB_USERNAME:-restogest}"
DB_PASSWORD="${DB_PASSWORD:-restogest}"
DB_DATABASE="${DB_DATABASE:-restogest}"
TEST_DATABASE="${DB_DATABASE}_test"
E2E_DATABASE="${DB_DATABASE}_e2e_test"
PG_SUPERUSER="${PG_SUPERUSER:-postgres}"

psql_admin() {
    if [ "$(id -u)" = "0" ] && id "$PG_SUPERUSER" >/dev/null 2>&1; then
        su "$PG_SUPERUSER" -c "psql -v ON_ERROR_STOP=1 -qtAX $(printf '%q ' "$@")"
    else
        psql -h "$DB_HOST" -p "$DB_PORT" -U "$PG_SUPERUSER" -v ON_ERROR_STOP=1 -qtAX "$@"
    fi
}

if ! [[ "$DB_USERNAME" =~ ^[a-z_][a-z0-9_]*$ && "$DB_DATABASE" =~ ^[a-z_][a-z0-9_]*$ ]]; then
    echo "Nom de rôle ou de base invalide." >&2
    exit 1
fi

if [ "$(psql_admin -c "select 1 from pg_roles where rolname = '${DB_USERNAME}'")" != "1" ]; then
    psql_admin -c "create role ${DB_USERNAME} login password '${DB_PASSWORD//\'/\'\'}'"
    echo "Rôle ${DB_USERNAME} créé."
fi

# CREATEDB : requis par les tests parallèles (bases « *_test_test_N »).
psql_admin -c "alter role ${DB_USERNAME} createdb"

for db in "$DB_DATABASE" "$TEST_DATABASE" "$E2E_DATABASE"; do
    if [ "$(psql_admin -c "select 1 from pg_database where datname = '${db}'")" != "1" ]; then
        psql_admin -c "create database ${db} owner ${DB_USERNAME} encoding 'UTF8' template template0"
        echo "Base ${db} créée."
    else
        echo "Base ${db} déjà présente."
    fi
done
