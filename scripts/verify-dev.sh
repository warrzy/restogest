#!/usr/bin/env bash
# Vérifie l'environnement de développement NABA RESTO du VPS et exécute toutes
# les vérifications (make report) contre les bases et l'instance Redis dédiées.
# Les tests utilisent restogest_test ; le serveur E2E écoute sur RG_APP_PORT+1.
#
#   sudo -u restogest /srv/restogest/app/scripts/verify-dev.sh
# Code de sortie : celui de make report (0 = tout a réussi et tout a été exécuté).
set -uo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

[ "$(id -un)" = "$RG_USER" ] || [ "$(id -u)" = "0" ] || die "Exécuter en tant que $RG_USER ou root."
if [ "$(id -u)" = "0" ]; then
    exec sudo -u "$RG_USER" -H RESTOGEST_CONF="$RESTOGEST_CONF" "$0" "$@"
fi

cd "$RG_DIR" || die "Dépôt absent : $RG_DIR"
export_test_env

log "Services"
failures=0
systemctl is-active --quiet postgresql && ok "postgresql actif" || { warn "postgresql inactif"; failures=$((failures + 1)); }
systemctl is-active --quiet restogest-redis && ok "restogest-redis actif" || { warn "restogest-redis inactif"; failures=$((failures + 1)); }
systemctl is-active --quiet restogest-web && ok "restogest-web actif" || warn "restogest-web inactif"
if curl -fsS "http://127.0.0.1:${RG_APP_PORT}/health" >/dev/null 2>&1; then
    ok "/health répond sur 127.0.0.1:${RG_APP_PORT}"
else
    warn "/health ne répond pas sur 127.0.0.1:${RG_APP_PORT}"
fi
[ "$failures" -eq 0 ] || die "Services indispensables inactifs (catégorie : infrastructure)."

log "Vérification complète (make report)"
make --no-print-directory report
status=$?

if [ "$status" -ne 0 ]; then
    log "Classement des échecs"
    latest="$(ls -td storage/reports/logs-* 2>/dev/null | head -1)"
    if [ -n "$latest" ]; then
        for f in "$latest"/*.log; do
            [ -s "$f" ] || continue
            if grep -qiE 'error|fail|✘' "$f"; then
                printf '  %-40s %s\n' "$(basename "$f" .log)" "$(classify_error "$(tail -40 "$f")")"
            fi
        done
    fi
fi
exit "$status"
