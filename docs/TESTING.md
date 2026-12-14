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

## Commandes

- `make verify-fast` : Pint (fichiers modifiés), ESLint (cache), vue-tsc,
  PHPStan, Pest en parallèle, Vitest. À lancer après chaque modification cohérente.
- `make verify` : validation Composer, lint complet, types, PHPStan, Pest,
  Vitest, migrations (fresh → reset → migrate sur la base de test), build de
  production, Playwright, audits Composer et npm (production).
- Ciblé : `vendor/bin/pest --filter=sante`, `npx vitest run resources/js/__tests__/navigation.test.ts`,
  `npx playwright test --project=mobile`.

## Playwright

- La configuration démarre `php artisan serve` si aucune application ne répond
  sur `E2E_BASE_URL` (défaut `http://127.0.0.1:8000`). Lancer `npm run build`
  avant (fait par `make test-e2e`).
- Navigateur : `npx playwright install chromium`. Si le téléchargement est
  impossible, utiliser un Chrome local :
  `PLAYWRIGHT_CHROMIUM_EXECUTABLE=/usr/bin/google-chrome make test-e2e`.
- Chaque test vérifie l'absence d'erreurs console et de réponses HTTP ≥ 400.

## Intégration continue

`.github/workflows/ci.yml` : quatre jobs (qualité PHP, frontend, tests backend
avec services PostgreSQL/Redis, Playwright), caches Composer/npm/PHPStan,
rapport Playwright publié en artefact en cas d'échec.
