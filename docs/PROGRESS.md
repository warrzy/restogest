# Avancement

## Phase actuelle

**Phase 0 — VALIDÉE le 2026-12-15** (CI verte sur `4516690`, installation depuis
`composer.lock` versionné ; `make report` local : 13 réussies, 0 échec,
1 non exécutée pour restriction réseau — audit Composer, vérifié en CI).
**Phase 1 — Identity et multi-tenant : en cours.** Reprise : `docs/SESSION_STATE.md`.

## Critères d'acceptation de la phase 0

| Critère | État | Preuve |
| --- | --- | --- |
| Le projet démarre, Vue et Inertia fonctionnent | ✔ CI | Playwright : navigation Inertia (requête `X-Inertia`) |
| Dépendances fonctionnelles | ✔ | `composer.lock` versionné (133 paquets), installé en CI et en local |
| PostgreSQL et migrations | ✔ CI | fresh → reset → migrate ; tests Feature sur PostgreSQL |
| Redis | ✔ CI | Test lecture/écriture + `/health` |
| Page d'accueil, design responsive | ✔ CI | 15 tests Playwright desktop/tablette/mobile, sans débordement |
| Build de production | ✔ CI + local | `vite build` |
| Tests backend | ✔ CI | Pest 17 tests / 60 assertions |
| Tests frontend | ✔ CI + local | Vitest 8/8 |
| Test navigateur de la page d'accueil | ✔ CI | Playwright |
| Contrôles de qualité | ✔ CI | Pint, Larastan niv. 8, ESLint, Prettier, vue-tsc, audits |
| Documentation à jour | ✔ | docs/ |
| Commandes d'automatisation | ✔ | `make report`, `verify-*`, `up LOCAL=1`, `browser`, `doctor` exécutés localement |

## Terminé

- Lot 1 : squelette Laravel 13, frontend Vue/Inertia/TS, design system,
  accueil, espace de gestion, `/health`, tests, outillage, Docker, CI, docs.
- Lot 2 : diagnostic d'environnement, navigateur Playwright, boucles de
  vérification, spécification phase 1, modèle multi-tenant.
- Lot 3 : push GitHub, CI verte en 5 exécutions (corrections Pint, Pest,
  Larastan), scripts VPS, `ci-status.sh`, classement des erreurs.

## Restant

1. Versionner `composer.lock` (artefact de l'exécution 49507064613).
2. Exécution CI de contrôle avec le lock, commit de validation.
3. Phase 1 selon `docs/PHASE1_SPEC.md`.

## Blocages

- KI-007 : artefacts CI non téléchargeables par l'agent ; Packagist bloqué (KI-001).
