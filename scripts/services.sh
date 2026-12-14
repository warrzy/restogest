#!/usr/bin/env bash
# Démarre / arrête PostgreSQL et Redis.
#   - avec Docker (par défaut si le démon répond) : services du docker-compose.yml ;
#   - sans Docker (LOCAL=1 ou Docker indisponible) : services système locaux.
set -euo pipefail

cd "$(dirname "$0")/.."
action="${1:-start}"

use_docker() {
    [ "${LOCAL:-0}" != "1" ] && command -v docker >/dev/null && docker info >/dev/null 2>&1
}

local_service() {
    local name="$1" verb="$2"
    if command -v service >/dev/null; then
        service "$name" "$verb" >/dev/null 2>&1 || sudo -n service "$name" "$verb"
    elif command -v systemctl >/dev/null; then
        sudo -n systemctl "$verb" "$name"
    else
        echo "Impossible de gérer le service $name automatiquement." >&2
        return 1
    fi
}

case "$action" in
    start)
        if use_docker; then
            docker compose up -d --wait postgres redis
        else
            local_service postgresql start
            local_service redis-server start
            ./scripts/db-setup.sh
        fi
        ;;
    stop)
        if use_docker; then
            docker compose down
        else
            local_service redis-server stop
            local_service postgresql stop
        fi
        ;;
    *)
        echo "Usage : $0 start|stop" >&2
        exit 2
        ;;
esac
