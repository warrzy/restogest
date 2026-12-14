# Tests et vérifications

## Pyramide

| Niveau | Outil | Emplacement | Commande |
| --- | --- | --- | --- |
| Architecture | Pest Arch | `tests/Arch` | `make test-backend` |
| Unitaires PHP | Pest | `tests/Unit` | `make test-backend` |
| Intégration PHP (HTTP, PostgreSQL, Redis) | Pest + plugin Laravel | `tests/Feature` | `make test-backend` |
| Unitaires/composants frontend | Vitest + Vue Test Utils (jsdom) | `resources/js/**/*.test.ts` | `make test-frontend` |
| Bout en bout | Playwright (desktop, tablette, mobile) | `tests/e2e` | `make test-e2e` |

## Bases isolées

Les tests Feature utilisent `restogest_test` (PostgreSQL réel, `RefreshDatabase`)
et les bases Redis 14/15. `tests/TestCase.php` interrompt les tests si la base
ne se termine pas par `_test`.

## Boucles de vérification

| Boucle | Commande | Contenu |
| --- | --- | --- |
| Rapide (après chaque modification) | `make verify-fast` | Fichiers modifiés vs `HEAD` (`BASE=` pour changer) : syntaxe PHP, Pint et ESLint/Prettier sur ces fichiers, PHPStan (cache), vue-tsc, tests Pest liés, `vitest --changed` |
| Intermédiaire (après une fonctionnalité) | `make verify-backend`, `make verify-frontend`, `make verify-e2e` | Module complet côté serveur, client, navigateur |
| Statique | `make quality` | Pint, ESLint, Prettier, vue-tsc, PHPStan |
| Complète, arrêt au premier échec | `make verify` | Backend et frontend en parallèle, puis E2E et audits |
| Complète, rapport consolidé | `make report` | Toutes les vérifications ; « non exécutée » si prérequis absent ; `storage/reports/latest.md` |
- Ciblé : `vendor/bin/pest --filter=sante`, `npx vitest run resources/js/__tests__/navigation.test.ts`,
  `npx playwright test --project=mobile`.

## Playwright

- La configuration démarre `php artisan serve` si aucune application ne répond
  sur `E2E_BASE_URL` (défaut `http://127.0.0.1:8000`). Lancer `npm run build`
  avant (fait par `make test-e2e`).
- Navigateur : sélection automatique par `scripts/browser.mjs`
  (`PLAYWRIGHT_CHROMIUM_EXECUTABLE` → navigateur Playwright → Chrome système).
  `make browser` effectue un vrai lancement et affiche le navigateur attendu,
  sa présence et celui retenu.
- Chaque test vérifie l'absence d'erreurs console et de réponses HTTP ≥ 400.

## Intégration continue

`.github/workflows/ci.yml` : job `composer` (génère `composer.lock` s'il manque,
artefact `composer-lock`), puis en parallèle qualité PHP (Pint, Larastan,
audit), frontend (ESLint, Prettier, vue-tsc, Vitest, build, audit), backend
(migrations fresh/reset/migrate, Pest sur PostgreSQL + Redis), Playwright.
Caches Composer/npm/PHPStan ; logs et rapports Playwright en artefacts en cas
d'échec. Permissions `contents: read`.
