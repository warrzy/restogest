# Environnement de développement sur VPS Ubuntu 24.04

Installation reproductible, idempotente et isolée de NABA RESTO sur un VPS
partagé avec d'autres applications. Aucun script ne supprime ni ne réinitialise
de données existantes.

## Isolation

| Élément | Valeur par défaut | Variable |
| --- | --- | --- |
| Utilisateur système | `restogest` (home `/srv/restogest`) | `RG_USER` |
| Code | `/srv/restogest/app` | `RG_DIR` |
| PostgreSQL | cluster système, rôle `restogest`, bases `restogest` et `restogest_test`, `CONNECT` retiré à `public` | `RG_DB_USER`, `RG_DB_NAME` |
| Redis | instance dédiée `restogest-redis.service`, `127.0.0.1:6380`, mot de passe, données `/var/lib/restogest-redis`, 256 Mo max | `RG_REDIS_PORT` |
| Application | `restogest-web.service` sur `127.0.0.1:8010` | `RG_APP_PORT` |
| File d'attente | `restogest-queue.service` | — |
| Tests navigateur | serveur temporaire sur `127.0.0.1:8011` (base de test) | — |
| Sauvegardes | `/var/backups/restogest` | `RG_BACKUP_DIR` |
| Configuration | `/etc/restogest/dev.conf` (644) | `RESTOGEST_CONF` |
| Secrets générés | `/etc/restogest/secrets.env` (640, root:restogest) | `RG_SECRETS` |

Le Redis système (port 6379) éventuellement utilisé par d'autres applications
n'est pas modifié. Rien n'écoute sur une interface publique : accès par
tunnel SSH (`ssh -L 8010:127.0.0.1:8010 vps`) ou derrière votre proxy inverse.

## Installation

```bash
# Sur le VPS, avec un compte sudo
git clone https://github.com/warrzy/restogest.git /tmp/restogest-install
sudo /tmp/restogest-install/scripts/install-dev.sh
# ou avec d'autres paramètres :
sudo RG_APP_PORT=8110 RG_REDIS_PORT=6390 /tmp/restogest-install/scripts/install-dev.sh
```

Étapes (sélectionnables avec `RG_STEPS="…"`) : `system` (PHP 8.3 et
extensions, PostgreSQL, Redis, outils), `user`, `composer` (installateur
officiel, signature SHA-384 vérifiée), `node` (Node.js 22 officiel, SHA-256
vérifié, dans `/opt`), `postgres`, `redis`, `app` (clone, `.env` en 600,
`composer install`, clé, `npm ci`, build, migrations), `services`, `browser`
(Chromium Playwright et dépendances système).

Relancer le script est sans danger : utilisateurs, rôles, bases, `.env`,
secrets et dépôt existants sont conservés ; seuls les fichiers de
configuration générés (unités systemd, `restogest.conf`) sont réécrits.

## Opérations courantes

| Besoin | Commande |
| --- | --- |
| Mettre à jour (Git en avance rapide, dépendances, build, migrations, redémarrage ; sauvegarde de la base avant) | `sudo /srv/restogest/app/scripts/update-dev.sh` |
| Vérifier (services, `/health`, `make report` sur les bases de test, classement des échecs) | `sudo -u restogest /srv/restogest/app/scripts/verify-dev.sh` |
| Sauvegarder (base, `.env`, Redis, bundle Git) | `sudo /srv/restogest/app/scripts/backup-dev.sh` |
| Sauvegarder avec rotation | `sudo KEEP_DAYS=14 /srv/restogest/app/scripts/backup-dev.sh` |
| Journaux | `journalctl -u restogest-web -u restogest-queue -u restogest-redis -f` |
| Rapport de vérification | `/srv/restogest/app/storage/reports/latest.md` |

`update-dev.sh` refuse de continuer s'il y a des modifications locales non
commitées ou un historique divergent (aucune fusion forcée).

## Domaines réseau nécessaires sur le VPS

`archive.ubuntu.com`/`security.ubuntu.com`, `getcomposer.org`,
`composer.github.io`, `repo.packagist.org`, `codeload.github.com`,
`github.com`, `nodejs.org`, `registry.npmjs.org`, `cdn.playwright.dev`
(et `playwright.download.prss.microsoft.com`).

## État de validation

Testé dans l'environnement de l'agent (Ubuntu 24.04, sans systemd) :
étapes `user` et `postgres` exécutées deux fois (idempotence vérifiée),
connexion avec le mot de passe généré, `backup-dev.sh --db-only`.
**Non testé sur un vrai VPS** : étapes `system`, `composer`, `node`, `redis`,
`services`, `app`, `browser` (systemd et réseau requis).
