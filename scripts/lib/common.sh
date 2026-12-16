#!/usr/bin/env bash
# Fonctions partagées par les scripts d'environnement VPS de NABA RESTO.
# Configuration surchargeable par variables d'environnement ou par
# /etc/restogest/dev.conf (créé par install-dev.sh).

RESTOGEST_CONF="${RESTOGEST_CONF:-/etc/restogest/dev.conf}"
if [ -f "$RESTOGEST_CONF" ]; then
    # shellcheck source=/dev/null
    . "$RESTOGEST_CONF"
fi

RG_USER="${RG_USER:-restogest}"
RG_DIR="${RG_DIR:-/srv/restogest/app}"
RG_REPO="${RG_REPO:-https://github.com/warrzy/restogest.git}"
RG_BRANCH="${RG_BRANCH:-main}"
RG_APP_PORT="${RG_APP_PORT:-8010}"
RG_REDIS_PORT="${RG_REDIS_PORT:-6380}"
RG_DB_NAME="${RG_DB_NAME:-restogest}"
RG_DB_USER="${RG_DB_USER:-restogest}"
RG_BACKUP_DIR="${RG_BACKUP_DIR:-/var/backups/restogest}"
RG_NODE_MAJOR="${RG_NODE_MAJOR:-22}"
RG_SECRETS="${RG_SECRETS:-/etc/restogest/secrets.env}"

log()  { printf '\033[36m[restogest]\033[0m %s\n' "$*"; }
ok()   { printf '  \033[32m✔\033[0m %s\n' "$*"; }
warn() { printf '  \033[33m!\033[0m %s\n' "$*" >&2; }
die()  { printf '  \033[31m✘\033[0m %s\n' "$*" >&2; exit 1; }

require_root() {
    [ "$(id -u)" = "0" ] || die "Ce script doit être exécuté en root (sudo)."
}

# Exécute une commande en tant qu'utilisateur applicatif, dans le dépôt.
as_app() {
    if [ "$(id -un)" = "$RG_USER" ]; then
        (cd "$RG_DIR" && "$@")
    else
        sudo -u "$RG_USER" -H bash -c 'cd "$1" && shift && exec "$@"' _ "$RG_DIR" "$@"
    fi
}

# Charge les secrets générés à l'installation (mots de passe PostgreSQL/Redis).
load_secrets() {
    if [ -r "$RG_SECRETS" ]; then
        # shellcheck source=/dev/null
        . "$RG_SECRETS"
    elif [ -f "$RG_SECRETS" ]; then
        die "Secrets illisibles ($RG_SECRETS) : exécuter en root ou en tant que $RG_USER."
    fi
}

# Variables d'environnement imposées aux tests (prioritaires sur phpunit.xml).
export_test_env() {
    load_secrets
    export DB_HOST=127.0.0.1 DB_PORT=5432 DB_DATABASE="${RG_DB_NAME}_test"
    export DB_USERNAME="$RG_DB_USER" DB_PASSWORD="${RG_DB_PASSWORD:-}"
    export REDIS_HOST=127.0.0.1 REDIS_PORT="$RG_REDIS_PORT" REDIS_PASSWORD="${RG_REDIS_PASSWORD:-}"
    # Serveur dédié aux tests navigateur (base de test), distinct du service de dev.
    export E2E_BASE_URL="http://127.0.0.1:$((RG_APP_PORT + 1))"
}

# Classe une erreur pour orienter le diagnostic (voir docs/TESTING.md).
classify_error() {
    local text="$1"
    case "$text" in
        *"403"*|*"Could not resolve host"*|*"Connection timed out"*|*"proxy"*|*"ECONNREFUSED"*registry*|*"curl error 6"*|*"Network is unreachable"*)
            echo "restriction-réseau" ;;
        *"Permission denied"*|*"EACCES"*|*"Operation not permitted"*|*"must be run as root"*)
            echo "permission" ;;
        *"could not find driver"*|*"not found"*|*"No such file"*|*"Class "*" not found"*|*"Cannot find module"*)
            echo "dépendance-manquante" ;;
        *"SQLSTATE[08006]"*|*"Connection refused"*|*"No space left"*|*"Cannot allocate memory"*)
            echo "infrastructure" ;;
        *"APP_KEY"*|*".env"*|*"SQLSTATE[28P01]"*|*"NOAUTH"*|*"WRONGPASS"*|*"config"*)
            echo "configuration" ;;
        *)
            echo "développement" ;;
    esac
}
