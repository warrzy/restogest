#!/usr/bin/env bash
# Déploiement de NABA RESTO en préproduction sur le VPS partagé.
#
#   sudo /srv/restogest/app/scripts/deploy-preprod.sh [commit]
#
# - Sérialisé : verrou flock (un seul déploiement à la fois, attente 10 min max).
# - Sauvegarde de la base avant toute modification (backup-dev.sh --db-only).
# - Code en avance rapide uniquement jusqu'au commit demandé (défaut : origin/main).
# - Migrations sans jamais de migrate:fresh ; caches Laravel reconstruits.
# - Contrôle /health après redémarrage ; en cas d'échec et sans nouvelle
#   migration, retour automatique au commit précédent.
# - Ne touche qu'aux services restogest-* et au pool PHP-FPM restogest-preprod.
set -euo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

target="${1:-}"
lock="${RG_DEPLOY_LOCK:-/var/lock/restogest-deploy.lock}"
health_url="${RG_HEALTH_URL:-http://127.0.0.1/health}"
health_host="${RG_HEALTH_HOST:-preprod.restogestpro.com}"

exec 9>"$lock"
log "Attente du verrou de déploiement ($lock)"
flock -w 600 9 || die "Un autre déploiement est en cours depuis plus de 10 minutes : abandon."
ok "Verrou obtenu"

[ -d "$RG_DIR/.git" ] || die "Dépôt absent ($RG_DIR) : installation initiale requise (docs/DEPLOYMENT.md)."
[ -z "$(as_app git status --porcelain --untracked-files=no)" ] \
    || die "Modifications locales non commitées dans $RG_DIR : déploiement annulé."

mkdir -p "$RG_BACKUP_DIR"
previous="$(as_app git rev-parse HEAD)"
log "Version en place : ${previous:0:7}"

"$here/backup-dev.sh" --db-only

as_app git fetch --prune origin "$RG_BRANCH"
target="${target:-$(as_app git rev-parse "origin/$RG_BRANCH")}"
as_app git merge-base --is-ancestor "$target" "origin/$RG_BRANCH" \
    || die "Le commit $target n'appartient pas à origin/$RG_BRANCH : refusé."
as_app git merge --ff-only "$target" || die "Avance rapide impossible vers $target."
ok "Code : $(as_app git log -1 --format='%h %s')"

migrations_before="$(as_app php artisan migrate:status --no-ansi 2>/dev/null | grep -c Ran || true)"

as_app composer install --no-interaction --prefer-dist --no-progress --no-dev --optimize-autoloader
as_app npm ci --no-audit --no-fund
as_app npm run build
as_app php artisan migrate --force --no-interaction
as_app php artisan optimize:clear >/dev/null
as_app php artisan optimize >/dev/null

migrations_after="$(as_app php artisan migrate:status --no-ansi 2>/dev/null | grep -c Ran || true)"

systemctl reload php8.3-fpm
systemctl restart restogest-queue 2>/dev/null || warn "Service restogest-queue absent."
ok "Services rechargés"

healthy=0
for _ in 1 2 3 4 5 6; do
    if curl -fsS -H "Host: $health_host" "$health_url" >/dev/null; then healthy=1; break; fi
    sleep 5
done

if [ "$healthy" = 1 ]; then
    ok "Préproduction opérationnelle : $(as_app git rev-parse --short HEAD)"
    echo "$(date -Is) $(as_app git rev-parse HEAD) ok" >> "$RG_BACKUP_DIR/deploy-history.log"
    exit 0
fi

warn "Contrôle /health en échec après déploiement."
if [ "$migrations_before" = "$migrations_after" ]; then
    warn "Aucune nouvelle migration : retour au commit ${previous:0:7}."
    # La branche locale recule ; le prochain déploiement repartira en avance rapide.
    as_app git reset --quiet --keep "$previous"
    as_app composer install --no-interaction --prefer-dist --no-progress --no-dev --optimize-autoloader
    as_app npm ci --no-audit --no-fund
    as_app npm run build
    as_app php artisan optimize:clear >/dev/null
    as_app php artisan optimize >/dev/null
    systemctl reload php8.3-fpm
    echo "$(date -Is) $target rollback->$previous" >> "$RG_BACKUP_DIR/deploy-history.log"
else
    warn "De nouvelles migrations ont été appliquées : pas de retour automatique."
    warn "Sauvegarde de la base disponible dans $RG_BACKUP_DIR."
    echo "$(date -Is) $target failed-with-migrations" >> "$RG_BACKUP_DIR/deploy-history.log"
fi
die "Déploiement en échec (journaux : $RG_DIR/storage/logs/laravel.log)."
