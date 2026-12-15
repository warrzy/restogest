# Diagnostic de l'environnement de l'agent

Diagnostic du 2026-12-14 (session de travail Claude, Ubuntu 24.04, 2 CPU, 7,8 Go).
Pour votre propre poste, lancez `make doctor`.

| Ressource | Statut | Erreur constatée | Impact réel | Solution disponible | Intervention humaine |
| --- | --- | --- | --- | --- | --- |
| Composer 2.8.12 (CLI) | ✔ | — | — | — | Non |
| Packagist (`repo.packagist.org`, `packagist.org`) | ✘ | HTTP 403 du proxy (domaine non autorisé) | **Bloquant** : aucune dépendance PHP, Laravel ne démarre pas ; Pest, PHPStan, Pint, migrations, E2E impossibles | Autoriser les domaines ; ou générer `composer.lock` + tests via GitHub Actions (nécessite le push) | **Oui** |
| Archives GitHub (`codeload.github.com`) | ✘ | HTTP 403 | Composer télécharge les paquets sous forme d'archives depuis ce domaine ; sans lui, repli lent sur `git clone` de chaque paquet | Autoriser le domaine | Oui (fortement recommandé) |
| GitHub (git, `github.com`) | ✔ | — | Clone et lecture fonctionnent | — | Non |
| API GitHub (`api.github.com`) | ◐ | Autorisée pour `warrzy/restogest` uniquement | Suffisant pour ce projet | — | Non |
| Push vers `warrzy/restogest` | ✔ (15/12) | Refusé le 14/12, autorisé explicitement le 15/12 | — | `git push origin main`, avance rapide | Non |
| API GitHub Actions (check-runs, journaux) | ✔ (15/12) | — | L'agent lit l'état et les journaux de la CI | `scripts/ci-status.sh` | Non |
| Artefacts GitHub Actions | ✘ | Redirection vers `*.blob.core.windows.net` refusée (403) | `composer.lock` généré en CI non récupérable par l'agent | Téléchargement par l'utilisateur, ou Packagist autorisé | Oui (une fois) |
| GitHub Actions sur le dépôt | ✔ | — | CI complète verte depuis `f4e9119` | — | Non |
| npm (`registry.npmjs.org`) | ✔ | — | — | — | Non |
| Docker (démon 29.10.1) | ✔ | — | — | — | Non |
| Docker Hub (`registry-1.docker.io`) | ✘ | HTTP 403 | Images non téléchargeables : `docker compose` non testé ici | Services locaux (`make up LOCAL=1`) ; autoriser `registry-1.docker.io`, `auth.docker.io`, `production.cloudflare.docker.com` | Optionnel |
| Navigateur Playwright (`cdn.playwright.dev`) | ✘ | HTTP 403 ; révision attendue `chromium-1259` absente | Aucun : Chrome système utilisé automatiquement | `scripts/browser.mjs` : Chrome 158 lancé avec succès (test réel) | Non |
| Google Chrome système | ✔ | — | Utilisé pour Playwright | — | Non |
| PostgreSQL 16.15 local | ✔ | — | Bases `restogest` et `restogest_test` créées | — | Non |
| Redis 7.0.15 local | ✔ | — | — | — | Non |
| PHP 8.3.6 + extensions | ✔ | `bcmath` absente | Aucun en phase 0 (montants en entiers) | Installée en CI et dans l'image Docker | Non |
| Node.js 22.23.5 / npm 10.9.9 | ✔ | — | — | — | Non |
| Système de fichiers | ✔ | — | Écriture OK, 60 Go libres | — | Non |

## Autorisations à accorder en une fois

Domaines réseau (sur claude.ai, dans **Paramètres > Capacités**, ou dans les
réglages de l'organisation sur un plan Team/Enterprise) :

1. `repo.packagist.org` et `packagist.org` — **indispensables**
2. `codeload.github.com` — fortement recommandé (téléchargement des paquets Composer)
3. `registry-1.docker.io`, `auth.docker.io`, `production.cloudflare.docker.com` — optionnels (tests Docker)
4. `cdn.playwright.dev` — optionnel (Chrome système déjà fonctionnel)

Push : autorisé par l'utilisateur le 2026-12-15 (avance rapide sur `main`, jamais de force push).
