#!/usr/bin/env bash
# Sauvegarde de l'environnement de développement NABA RESTO du VPS :
#   - base PostgreSQL de développement (pg_dump, format custom) ;
#   - fichier .env (mode 600) ;
#   - instantané Redis dédié (si accessible) ;
#   - historique Git complet (git bundle).
# Ne supprime rien par défaut. KEEP_DAYS=N supprime uniquement les sauvegardes
# NABA RESTO de plus de N jours dans RG_BACKUP_DIR.
#
#   sudo ./scripts/backup-dev.sh [--db-only]
set -euo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

db_only=0
[ "${1:-}" = "--db-only" ] && db_only=1

load_secrets
stamp="$(date +%Y%m%d-%H%M%S)"
dest="$RG_BACKUP_DIR/$stamp"
umask 077
mkdir -p "$dest"

log "Sauvegarde dans $dest"
PGPASSWORD="${RG_DB_PASSWORD:-}" pg_dump -h 127.0.0.1 -U "$RG_DB_USER" -Fc -f "$dest/${RG_DB_NAME}.dump" "$RG_DB_NAME"
ok "Base ${RG_DB_NAME} : $(du -h "$dest/${RG_DB_NAME}.dump" | cut -f1)"

if [ "$db_only" = 0 ]; then
    [ -f "$RG_DIR/.env" ] && cp "$RG_DIR/.env" "$dest/env" && ok ".env copié"
    if REDISCLI_AUTH="${RG_REDIS_PASSWORD:-}" redis-cli -p "$RG_REDIS_PORT" --rdb "$dest/redis.rdb" >/dev/null 2>&1; then
        ok "Instantané Redis"
    else
        warn "Instantané Redis impossible (instance arrêtée ou droits insuffisants)"
    fi
    git -C "$RG_DIR" bundle create "$dest/restogest.bundle" --all >/dev/null 2>&1 && ok "Bundle Git" \
        || warn "Bundle Git impossible"
fi

if [ "$(id -u)" = "0" ] && id "$RG_USER" >/dev/null 2>&1; then
    chown -R "$RG_USER:$RG_USER" "$dest"
fi

if [ -n "${KEEP_DAYS:-}" ]; then
    [[ "$KEEP_DAYS" =~ ^[0-9]+$ ]] && [ "$KEEP_DAYS" -ge 1 ] || die "KEEP_DAYS invalide."
    find "$RG_BACKUP_DIR" -mindepth 1 -maxdepth 1 -type d -regex '.*/[0-9]\{8\}-[0-9]\{6\}' -mtime +"$KEEP_DAYS" -print -exec rm -rf {} + \
        | sed 's/^/  supprimé : /'
fi

ok "Sauvegarde terminée"
echo "Restauration de la base : pg_restore -h 127.0.0.1 -U $RG_DB_USER -d <base_vide> $dest/${RG_DB_NAME}.dump"
