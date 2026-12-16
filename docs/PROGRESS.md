# Avancement

## Phase actuelle

**Phase 0 — VALIDÉE (2026-12-15).** **Phase 1 — Identité et multi-tenant :
VALIDÉE (2026-12-15)**, CI verte sur `a006ca5`
(https://github.com/warrzy/restogest/actions/runs/49570683829).
Priorités P0–P9 (voir `docs/ROADMAP.md`). **P2 (marque et refonte) : lot 1
livré le 2026-12-16** — renommage NABA RESTO (éditeur ECOM TOUCH), identité
visuelle, page d'accueil commerciale. Reprise : `docs/SESSION_STATE.md`.

## Lot P2-1 (2026-12-16) — tests réellement exécutés

`make report` : 13 vérifications réussies, 0 échec, 1 non exécutée (audit
Composer, réseau ; couvert par la CI). Pest 82/82, Vitest 11/11, Playwright
26/26 (desktop, tablette, mobile). Captures : accueil ordinateur et mobile,
connexion, tableau de bord, 404.

## Lot P3 (2026-12-16) — super administration SaaS

Livré selon `docs/P3_SPEC.md` :

- espace `/super-admin` avec 2FA TOTP obligatoire ;
- tableau de bord fondé sur les données réelles, avec l'état technique déplacé
  depuis `/app` ;
- entreprises (suspension, export, accès support temporaire) et utilisateurs
  (suspension, révocation des sessions, réinitialisation) ;
- offres versionnées et abonnements (cycle de vie, échéances, quotas) ;
- CMS du site (brouillon, publication, historique, médias, SEO) ;
- paramètres de la plateforme, dont la maintenance ;
- SMTP Hostinger en sandbox, avec journal et modèles HTML ;
- catalogue d'intégrations ;
- choix d'espace après connexion ;
- commande `naba:platform-admin`.

Tests exécutés : Pest 138/138, Vitest 16/16, Playwright 32/32 (dont six
parcours super admin), Larastan 0 erreur, Pint, ESLint, Prettier, vue-tsc et
build OK.

## Lot P4-1 (2026-12-16) — catalogue

Livré selon `docs/P4_SPEC.md` :

- taux de taxe définis par l'organisation (points de base, aucun taux
  prérempli) ;
- catégories, produits, variantes et groupes de suppléments ;
- import et export CSV (tout ou rien, par SKU) ;
- quota de produits appliqué ;
- permissions `catalog.view` et `tax.manage` ;
- clés étrangères composites interdisant les références entre organisations.

Tests : 6 tests Pest (isolation, permissions, quotas, import) et le parcours
Playwright P4-01.

Prochaine action : P4-2 (formules, prix par établissement, photos), puis la
préparation de P5 (caisse tactile, équipements, KORI CAISSE).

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

Voir `docs/ROADMAP.md` (P1 à P9).

## Blocages

- KI-007 : artefacts CI non téléchargeables par l'agent ; Packagist bloqué (KI-001).
