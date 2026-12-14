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
| Push vers `warrzy/restogest` | ✘ | Droits GitHub OK (admin), mais action refusée par le contrôle automatique des actions de la session | Pas de sauvegarde distante, pas de CI déclenchée | Archive ZIP fournie ; push à approuver | **Oui** (approbation) |
| API GitHub Actions | ✘ | « Access to this GitHub Actions path is not permitted through this proxy » (403) | L'agent ne peut pas lire les résultats de CI via `/actions` ; l'API des statuts de commit reste à tester après le premier push | Lire les « check runs » du commit si autorisé ; sinon consultation par l'utilisateur | Peut-être |
| GitHub Actions sur le dépôt | ? | Non vérifiable (API bloquée) | Dépôt public : Actions normalement actif | Vérifier l'onglet Actions après le push | Peut-être |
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

Action : approuver le push de l'agent vers `warrzy/restogest` (branche `main`,
avance rapide uniquement).
