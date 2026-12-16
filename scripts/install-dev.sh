#!/usr/bin/env bash
# Installation reproductible de l'environnement de développement NABA RESTO
# sur un VPS Ubuntu 24.04. Idempotent : peut être relancé sans risque ;
# ne supprime ni ne réinitialise aucune donnée existante.
#
#   sudo ./scripts/install-dev.sh
#   sudo RG_STEPS="system postgres redis" ./scripts/install-dev.sh   # étapes choisies
#
# Isolation (coexistence avec d'autres applications) :
#   - utilisateur système dédié « restogest », répertoire /srv/restogest ;
#   - rôle et bases PostgreSQL dédiés (restogest, restogest_test) ;
#   - instance Redis dédiée (restogest-redis.service, 127.0.0.1:6380, mot de passe) ;
#   - services systemd préfixés « restogest- », écoute sur 127.0.0.1 uniquement.
# Voir docs/VPS_SETUP.md.
set -euo pipefail

here="$(cd "$(dirname "$0")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

STEPS="${RG_STEPS:-system user composer node postgres redis app services browser}"
has_step() { [[ " $STEPS " == *" $1 "* ]]; }

require_root
. /etc/os-release
[ "${ID:-}" = "ubuntu" ] && [ "${VERSION_ID:-}" = "24.04" ] \
    || warn "Système ${PRETTY_NAME:-inconnu} : script conçu et testé pour Ubuntu 24.04."

install -d -m 755 /etc/restogest

# --- Configuration persistante -----------------------------------------------
if [ ! -f "$RESTOGEST_CONF" ]; then
    cat >"$RESTOGEST_CONF" <<EOF
# Configuration NABA RESTO (environnement de développement VPS).
RG_USER=$RG_USER
RG_DIR=$RG_DIR
RG_REPO=$RG_REPO
RG_BRANCH=$RG_BRANCH
RG_APP_PORT=$RG_APP_PORT
RG_REDIS_PORT=$RG_REDIS_PORT
RG_DB_NAME=$RG_DB_NAME
RG_DB_USER=$RG_DB_USER
RG_BACKUP_DIR=$RG_BACKUP_DIR
RG_NODE_MAJOR=$RG_NODE_MAJOR
EOF
    chmod 644 "$RESTOGEST_CONF"
    ok "Configuration écrite : $RESTOGEST_CONF"
fi

# --- Secrets générés une seule fois ------------------------------------------
if [ ! -f "$RG_SECRETS" ]; then
    umask 077
    {
        echo "# Secrets NABA RESTO — générés le $(date -Iseconds). Ne pas versionner."
        echo "RG_DB_PASSWORD=$(openssl rand -hex 24)"
        echo "RG_REDIS_PASSWORD=$(openssl rand -hex 24)"
    } >"$RG_SECRETS"
    umask 022
    ok "Secrets générés : $RG_SECRETS (mode 600)"
fi
load_secrets

# --- Paquets système -----------------------------------------------------------
if has_step system; then
    log "Paquets système"
    export DEBIAN_FRONTEND=noninteractive
    apt-get update -qq
    apt-get install -y -qq --no-install-recommends \
        ca-certificates curl git unzip make openssl sudo rsync xz-utils \
        php8.3-cli php8.3-pgsql php8.3-redis php8.3-intl php8.3-mbstring php8.3-xml \
        php8.3-curl php8.3-zip php8.3-bcmath php8.3-sqlite3 \
        postgresql postgresql-client redis-server >/dev/null
    ok "PHP $(php -r 'echo PHP_VERSION;'), PostgreSQL, Redis installés"
fi

# --- Utilisateur applicatif ----------------------------------------------------
if has_step user; then
    log "Utilisateur $RG_USER"
    if ! id "$RG_USER" >/dev/null 2>&1; then
        useradd --system --create-home --home-dir "/srv/$RG_USER" --shell /bin/bash "$RG_USER"
        ok "Utilisateur créé"
    else
        ok "Utilisateur déjà présent"
    fi
    install -d -o "$RG_USER" -g "$RG_USER" -m 750 "$(dirname "$RG_DIR")"
    chown root:"$RG_USER" "$RG_SECRETS" && chmod 640 "$RG_SECRETS"
    install -d -o "$RG_USER" -g "$RG_USER" -m 750 "$RG_BACKUP_DIR"
fi

# --- Composer (installateur officiel, signature vérifiée) ---------------------
if has_step composer; then
    log "Composer"
    if command -v composer >/dev/null; then
        ok "$(composer --version --no-ansi 2>/dev/null | head -1)"
    else
        tmp="$(mktemp -d)"
        expected="$(curl -fsSL https://composer.github.io/installer.sig)"
        curl -fsSL https://getcomposer.org/installer -o "$tmp/composer-setup.php"
        actual="$(php -r "echo hash_file('sha384', '$tmp/composer-setup.php');")"
        [ "$expected" = "$actual" ] || { rm -rf "$tmp"; die "Signature de l'installateur Composer invalide."; }
        php "$tmp/composer-setup.php" --quiet --install-dir=/usr/local/bin --filename=composer
        rm -rf "$tmp"
        ok "Composer installé"
    fi
fi

# --- Node.js (archive officielle, somme SHA-256 vérifiée) ---------------------
if has_step node; then
    log "Node.js $RG_NODE_MAJOR"
    current="$(node -v 2>/dev/null || true)"
    if [[ "$current" == v${RG_NODE_MAJOR}.* ]]; then
        ok "Node.js $current déjà installé"
    else
        arch="$(dpkg --print-architecture)"; [ "$arch" = "amd64" ] && arch=x64
        base="https://nodejs.org/dist/latest-v${RG_NODE_MAJOR}.x"
        tmp="$(mktemp -d)"
        curl -fsSL "$base/SHASUMS256.txt" -o "$tmp/SHASUMS256.txt"
        file="$(grep -oE "node-v[0-9.]+-linux-${arch}\.tar\.xz" "$tmp/SHASUMS256.txt" | head -1)"
        [ -n "$file" ] || die "Archive Node.js introuvable pour $arch."
        curl -fsSL "$base/$file" -o "$tmp/$file"
        (cd "$tmp" && grep " $file\$" SHASUMS256.txt | sha256sum -c --quiet -) || die "Somme SHA-256 Node.js invalide."
        dest="/opt/${file%.tar.xz}"
        [ -d "$dest" ] || tar -xJf "$tmp/$file" -C /opt
        for bin in node npm npx; do ln -sfn "$dest/bin/$bin" "/usr/local/bin/$bin"; done
        rm -rf "$tmp"
        ok "Node.js $(node -v) installé dans $dest"
    fi
fi

# --- PostgreSQL : rôle et bases dédiés ----------------------------------------
if has_step postgres; then
    log "PostgreSQL"
    systemctl enable --now postgresql >/dev/null 2>&1 || service postgresql start
    psqlq() { sudo -u postgres psql -v ON_ERROR_STOP=1 -qtAX "$@"; }
    if [ "$(psqlq -c "select 1 from pg_roles where rolname='${RG_DB_USER}'")" != "1" ]; then
        psqlq -c "create role ${RG_DB_USER} login password '${RG_DB_PASSWORD}'"
        ok "Rôle ${RG_DB_USER} créé"
    else
        # Aligne le mot de passe sur le fichier de secrets (aucune donnée touchée).
        psqlq -c "alter role ${RG_DB_USER} password '${RG_DB_PASSWORD}'"
        ok "Rôle ${RG_DB_USER} présent"
    fi
    # CREATEDB : requis par les tests parallèles (bases « *_test_test_N »).
    psqlq -c "alter role ${RG_DB_USER} createdb"
    for db in "$RG_DB_NAME" "${RG_DB_NAME}_test"; do
        if [ "$(psqlq -c "select 1 from pg_database where datname='${db}'")" != "1" ]; then
            psqlq -c "create database ${db} owner ${RG_DB_USER} encoding 'UTF8' template template0"
            ok "Base ${db} créée"
        else
            ok "Base ${db} déjà présente (conservée)"
        fi
        psqlq -c "revoke all on database ${db} from public"
    done
fi

# --- Redis : instance dédiée --------------------------------------------------
if has_step redis; then
    log "Redis (instance dédiée 127.0.0.1:${RG_REDIS_PORT})"
    install -d -o redis -g redis -m 750 /var/lib/restogest-redis
    conf=/etc/redis/restogest.conf
    umask 027
    cat >"$conf.new" <<EOF
# Instance Redis dédiée à NABA RESTO (générée par install-dev.sh).
bind 127.0.0.1 -::1
port ${RG_REDIS_PORT}
protected-mode yes
requirepass ${RG_REDIS_PASSWORD}
dir /var/lib/restogest-redis
appendonly yes
supervised systemd
daemonize no
maxmemory 256mb
maxmemory-policy noeviction
EOF
    umask 022
    chown redis:redis "$conf.new"
    if ! cmp -s "$conf.new" "$conf" 2>/dev/null; then mv "$conf.new" "$conf"; else rm -f "$conf.new"; fi
    cat >/etc/systemd/system/restogest-redis.service <<EOF
[Unit]
Description=Redis dédié à NABA RESTO
After=network.target

[Service]
Type=notify
User=redis
Group=redis
ExecStart=/usr/bin/redis-server ${conf}
Restart=on-failure
NoNewPrivileges=true
ProtectSystem=full
ProtectHome=true
PrivateTmp=true
ReadWritePaths=/var/lib/restogest-redis

[Install]
WantedBy=multi-user.target
EOF
    systemctl daemon-reload
    systemctl enable --now restogest-redis >/dev/null
    systemctl restart restogest-redis
    sleep 1
    REDISCLI_AUTH="$RG_REDIS_PASSWORD" redis-cli -p "$RG_REDIS_PORT" ping | grep -q PONG && ok "Redis répond" \
        || die "Redis dédié ne répond pas (journalctl -u restogest-redis)."
fi

# --- Application ----------------------------------------------------------------
if has_step app; then
    log "Application ($RG_DIR, branche $RG_BRANCH)"
    if [ ! -d "$RG_DIR/.git" ]; then
        [ -e "$RG_DIR" ] && [ -n "$(ls -A "$RG_DIR" 2>/dev/null)" ] && die "$RG_DIR existe et n'est pas un dépôt Git : abandon."
        sudo -u "$RG_USER" -H git clone --branch "$RG_BRANCH" "$RG_REPO" "$RG_DIR"
        ok "Dépôt cloné"
    else
        ok "Dépôt présent (mise à jour : scripts/update-dev.sh)"
    fi

    if [ ! -f "$RG_DIR/.env" ]; then
        as_app cp .env.example .env
        as_app sed -i \
            -e "s|^APP_ENV=.*|APP_ENV=local|" \
            -e "s|^APP_URL=.*|APP_URL=http://127.0.0.1:${RG_APP_PORT}|" \
            -e "s|^DB_DATABASE=.*|DB_DATABASE=${RG_DB_NAME}|" \
            -e "s|^DB_USERNAME=.*|DB_USERNAME=${RG_DB_USER}|" \
            -e "s|^DB_PASSWORD=.*|DB_PASSWORD=${RG_DB_PASSWORD}|" \
            -e "s|^REDIS_PASSWORD=.*|REDIS_PASSWORD=${RG_REDIS_PASSWORD}|" \
            -e "s|^REDIS_PORT=.*|REDIS_PORT=${RG_REDIS_PORT}|" \
            .env
        chmod 600 "$RG_DIR/.env"
        ok ".env créé (mode 600)"
    else
        ok ".env existant conservé"
    fi

    as_app composer install --no-interaction --prefer-dist --no-progress
    grep -qE '^APP_KEY=.+' "$RG_DIR/.env" || as_app php artisan key:generate --no-interaction
    as_app npm ci --no-audit --no-fund
    as_app npm run build
    as_app php artisan migrate --force --no-interaction
    ok "Dépendances installées, frontend compilé, migrations appliquées"
fi

# --- Services systemd -------------------------------------------------------------
if has_step services; then
    log "Services systemd restogest-web, restogest-queue"
    php_bin="$(command -v php)"
    common="User=${RG_USER}
Group=${RG_USER}
WorkingDirectory=${RG_DIR}
Restart=on-failure
RestartSec=3
NoNewPrivileges=true
ProtectSystem=full
PrivateTmp=true"
    cat >/etc/systemd/system/restogest-web.service <<EOF
[Unit]
Description=NABA RESTO — serveur de développement (127.0.0.1:${RG_APP_PORT})
After=network.target postgresql.service restogest-redis.service

[Service]
${common}
ExecStart=${php_bin} artisan serve --host=127.0.0.1 --port=${RG_APP_PORT} --no-reload

[Install]
WantedBy=multi-user.target
EOF
    cat >/etc/systemd/system/restogest-queue.service <<EOF
[Unit]
Description=NABA RESTO — file d'attente
After=network.target postgresql.service restogest-redis.service

[Service]
${common}
ExecStart=${php_bin} artisan queue:work redis --sleep=3 --tries=3 --max-time=3600

[Install]
WantedBy=multi-user.target
EOF
    systemctl daemon-reload
    systemctl enable --now restogest-web restogest-queue >/dev/null
    systemctl restart restogest-web restogest-queue
    ok "Services actifs"
fi

# --- Navigateur pour Playwright ---------------------------------------------------
if has_step browser; then
    log "Navigateur Playwright"
    (cd "$RG_DIR" && npx --yes playwright install-deps chromium >/dev/null)
    as_app npx playwright install chromium
    as_app node scripts/browser.mjs
fi

log "Installation terminée. Vérification : sudo -u $RG_USER $RG_DIR/scripts/verify-dev.sh"
