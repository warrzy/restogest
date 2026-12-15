# Avancement

## Phase actuelle

**Phase 0 — Socle technique : VÉRIFIÉE EN CI (`f4e9119`, entièrement verte),
non clôturée** : `composer.lock` reste à versionner (KI-007). État de reprise
détaillé : `docs/SESSION_STATE.md`. Dernière mise à jour : 2026-12-15.

## Critères d'acceptation de la phase 0

| Critère | État | Preuve |
| --- | --- | --- |
| Le projet démarre, Vue et Inertia fonctionnent | ✔ CI | Playwright : navigation Inertia (requête `X-Inertia`) |
| Dépendances fonctionnelles | ◐ | Résolues en CI (133 paquets) ; lock non versionné |
| PostgreSQL et migrations | ✔ CI | fresh → reset → migrate ; tests Feature sur PostgreSQL |
| Redis | ✔ CI | Test lecture/écriture + `/health` |
| Page d'accueil, design responsive | ✔ CI | 15 tests Playwright desktop/tablette/mobile, sans débordement |
| Build de production | ✔ CI + local | `vite build` |
| Tests backend | ✔ CI | Pest 17 tests / 60 assertions |
| Tests frontend | ✔ CI + local | Vitest 8/8 |
| Test navigateur de la page d'accueil | ✔ CI | Playwright |
| Contrôles de qualité | ✔ CI | Pint, Larastan niv. 8, ESLint, Prettier, vue-tsc, audits |
| Documentation à jour | ✔ | docs/ |
| Commandes d'automatisation | ◐ | Frontend, `up LOCAL=1`, `browser`, `report` testés localement ; cibles PHP testées seulement via leurs équivalents CI |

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
