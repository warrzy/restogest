# Avancement

## Phase actuelle

**Phase 0 — VALIDÉE (2026-12-15).** **Phase 1 — Identité et multi-tenant :
VALIDÉE (2026-12-15)**, CI verte sur `a006ca5`
(https://github.com/warrzy/restogest/actions/runs/49570683829).
Phase 2 non commencée. Reprise : `docs/SESSION_STATE.md`.

## Critères de validation de la phase 1

| Critère | État | Preuve |
| --- | --- | --- |
| Créer son compte | ✔ | Pest Auth, Playwright 01 |
| Créer son organisation | ✔ | Pest Onboarding, Playwright 02, 12 |
| Créer plusieurs établissements | ✔ | Pest Establishment, Playwright 03, 05 |
| Inviter ses collaborateurs | ✔ | Pest Invitation, Playwright 07-08 |
| Gérer leurs permissions | ✔ | Pest Members/Isolation, Playwright 09-10 |
| Changer d'établissement | ✔ | Pest Establishment, Playwright 06 |
| Données réellement persistées (PostgreSQL) | ✔ | Pest Feature sur PostgreSQL, rechargements Playwright |
| Organisations isolées | ✔ | 14 tests d'isolation + contraintes de base + Playwright 11 |
| Mobile et ordinateur | ✔ | Playwright 15 (3 formats), absence de débordement |
| Parcours critiques testés | ✔ | 15 parcours, 23 tests navigateur |
| CI complète verte | ✔ | Exécution 49570683829 |
| Code sauvegardé sur GitHub | ✔ | `origin/main` |
| Documentation à jour | ✔ | docs/ |

## Fonctionnalités livrées en phase 1

- Authentification : inscription, connexion, « rester connecté »,
  déconnexion, mot de passe oublié et réinitialisation, vérification d'e-mail,
  profil, changement de mot de passe (autres sessions déconnectées), avatar,
  comptes désactivés, limitation des tentatives, session expirée, messages
  en français, boîte aux lettres de développement.
- Onboarding en 5 étapes avec reprise, idempotence et transaction.
- Organisations : consultation, modification (RCCM, identifiant fiscal, forme
  juridique facultatifs), logo, paramètres par défaut, archivage contrôlé,
  changement d'organisation, création d'organisations supplémentaires.
- Établissements : liste, recherche, filtres, création, détail, modification,
  activation/désactivation, horaires, fermetures, services, affectations,
  sélection de l'établissement actif conservée.
- Collaborateurs : liste filtrée selon le périmètre, invitation (temporaire,
  usage unique, révocable, liée à l'e-mail et à l'organisation), renvoi,
  annulation, comptes existants, modification de rôle et d'affectations,
  désactivation/réactivation, protection du dernier propriétaire.
- RBAC : 9 rôles, 26 permissions (docs/PERMISSIONS.md), délégation au
  moindre privilège ; journal d'audit immuable ; données de démonstration.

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
