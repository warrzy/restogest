# Avancement

## Phase actuelle

**Phase 0 — Socle technique : NON VALIDÉE (bloquée par l'accès à Packagist, KI-001).**
Dernière mise à jour : 2026-12-14.

## Terminé

- Squelette Laravel 13 (officiel, GitHub) adapté : `composer.json` (Inertia 3.8,
  Pest 4.7, Larastan 3.16), plateforme PHP 8.3.
- Frontend : Vue 3.5, TypeScript 6.0 strict, Inertia 3.11, Tailwind 4.3,
  shadcn-vue (button, card, badge, sheet, separator), Lucide, Vite 8.4,
  police Inter auto-hébergée. `package-lock.json` généré.
- Système de design (`resources/css/app.css`, `docs/DESIGN_SYSTEM.md`),
  contrastes calculés.
- Page d'accueil publique (`/`), espace de gestion (`/app`) avec navigation
  latérale + barre supérieure + tiroir mobile, tableau de bord (état des
  services, état vide), point de santé `/health`.
- Tests écrits : Pest (pages Inertia, PostgreSQL, migrations, Redis, santé
  200/503, architecture), Vitest (navigation, SidebarNav), Playwright
  (accueil, navigation Inertia, tableau de bord, responsive, santé).
- Outillage : ESLint, Prettier, Pint, PHPStan niveau 8, Makefile (19 cibles),
  scripts `doctor`, `services`, `db-setup`, `check-migrations`.
- Docker Compose (PostgreSQL 16, Redis 7, app PHP 8.3, Vite), CI GitHub Actions
  (4 jobs parallèles/chaînés), documentation complète, `CLAUDE.md`.
- Bases locales `restogest` et `restogest_test` créées (rôle `restogest`).

## En cours

- Installation Composer et vérification backend (bloquée, KI-001).

## Restant pour valider la phase 0

1. `composer update` → génère `composer.lock`, `vendor/`.
2. `cp .env.example .env && php artisan key:generate && php artisan migrate`.
3. `make verify` (Pint, PHPStan, Pest, migrations, Playwright via
   `PLAYWRIGHT_CHROMIUM_EXECUTABLE=/usr/bin/google-chrome`), corrections éventuelles.
4. Vérification visuelle (captures desktop/tablette/mobile).
5. Commit local.

## Tests réellement exécutés (2026-12-14)

| Vérification | Résultat |
| --- | --- |
| `vue-tsc --noEmit` | ✔ 0 erreur |
| ESLint (17 fichiers, `--max-warnings=0`) | ✔ |
| Prettier `--check` | ✔ |
| Vitest | ✔ 2 fichiers, 8 tests |
| `vite build` (production) | ✔ |
| `make help`, `scripts/doctor.sh` | ✔ (doctor signale correctement vendor/.env absents, code 1) |
| `scripts/db-setup.sh` (2 exécutions, idempotence) | ✔ |
| `docker compose config` | ✔ syntaxe valide |
| YAML CI | ✔ analysé |
| Pest, PHPStan, Pint, migrations, Playwright, démarrage Laravel | **non vérifiés** (pas de `vendor/`) |
| Conteneurs Docker | **non vérifiés** (Docker Hub inaccessible, KI-002) |

## Dernière vérification réussie

Vérifications frontend complètes ci-dessus, 2026-12-14.

## Blocages

- KI-001 Packagist inaccessible (bloquant pour tout le backend).
- KI-002 Docker Hub inaccessible (non bloquant : services locaux).

## Prochaine action

Dès que `repo.packagist.org` est autorisé : étapes 1 à 5 de « Restant ».
Puis phase 1 (Identity + Tenancy, voir ROADMAP.md).
