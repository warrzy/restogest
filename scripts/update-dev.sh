#!/usr/bin/env bash
# Met à jour l'environnement de développement NABA RESTO sur le VPS :
# récupération Git en avance rapide uniquement, dépendances, build, migrations
# (jamais de migrate:fresh), redémarrage des services.
#
#   sudo ./scripts/update-dev.sh        (ou en tant que l'utilisateur restogest)
set -euo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

[ -d "$RG_DIR/.git" ] || die "Dépôt absent ($RG_DIR) : lancer install-dev.sh."

log "Sauvegarde préalable de la base"
if [ "$(id -u)" = "0" ] || [ "$(id -un)" = "$RG_USER" ]; then
    "$here/backup-dev.sh" --db-only
fi

log "Récupération du code ($RG_BRANCH, avance rapide uniquement)"
if [ -n "$(as_app git status --porcelain --untracked-files=no)" ]; then
    die "Modifications locales non commitées dans $RG_DIR : mise à jour annulée (rien n'a été modifié)."
fi
as_app git fetch --prune origin "$RG_BRANCH"
as_app git merge --ff-only "origin/$RG_BRANCH" || die "Historique divergent : fusion en avance rapide impossible, intervention manuelle requise."
ok "Code à jour : $(as_app git log -1 --format='%h %s')"

log "Dépendances, build, migrations"
as_app composer install --no-interaction --prefer-dist --no-progress
as_app npm ci --no-audit --no-fund
as_app npm run build
as_app php artisan migrate --force --no-interaction
as_app php artisan optimize:clear >/dev/null
ok "Application à jour"

if [ "$(id -u)" = "0" ]; then
    systemctl restart restogest-web restogest-queue
    ok "Services redémarrés"
else
    warn "Redémarrage des services à faire en root : systemctl restart restogest-web restogest-queue"
fi
