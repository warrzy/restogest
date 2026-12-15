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

## Parcours navigateur (phase 1)

| Fichier | Parcours |
| --- | --- |
| `onboarding.spec.ts` | 01-04 inscription complète, organisation, premier établissement, déconnexion/reconnexion ; 12 reprise d'un onboarding interrompu (+ double clic) |
| `establishments.spec.ts` | 05-06 second établissement, horaires, recherche, changement d'établissement actif conservé |
| `collaborators.spec.ts` | 07-10 invitation, acceptation via l'e-mail (boîte de développement), modification du rôle, désactivation et perte d'accès |
| `security.spec.ts` | 11 refus d'accès à une organisation étrangère, responsable limité, 13 modification du profil, 14 réinitialisation du mot de passe |
| `responsive.spec.ts` | 15 navigation ordinateur / tablette / mobile, barre latérale rétractable, changement d'organisation |
| `home.spec.ts` | Accueil, accès protégé, page 404, santé |

Projets : `desktop` (tous), `tablet` et `mobile` (`home` et `responsive`).

## Playwright

- La configuration démarre le serveur PHP intégré sur `E2E_BASE_URL` (défaut
  `http://127.0.0.1:8001`) avec la base `restogest_e2e_test`, la file en mode
  synchrone et la boîte aux lettres de développement ; `tests/e2e/global-setup.ts`
  réinitialise cette base et charge `DemoSeeder`. Lancer `npm run build` avant
  (fait par `make test-e2e`). `E2E_REUSE_SERVER=1` réutilise un serveur déjà démarré.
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
