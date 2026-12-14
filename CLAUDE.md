# CLAUDE.md — Instructions permanentes du projet RestoGest

RestoGest est un SaaS de gestion de restaurants (marché francophone et
ouest-africain). Monolithe modulaire Laravel + Vue 3/Inertia, PostgreSQL
partagé multi-tenant, Redis. Interface et documentation en français.

## 1. Démarrage de chaque session (obligatoire)

1. Lire ce fichier, puis `docs/PROGRESS.md` (phase, tâches, blocages, prochaine action).
2. Consulter selon le besoin : `docs/ARCHITECTURE.md`, `docs/DECISIONS.md`,
   `docs/KNOWN_ISSUES.md`, `docs/BUSINESS_RULES.md`, `docs/TESTING.md`.
3. `git status`, `git log --oneline -15` : identifier le travail existant.
4. `make doctor` : vérifier l'environnement (services, dépendances, .env).
5. Reprendre à la « Prochaine action » de `docs/PROGRESS.md`. Ne jamais
   réinitialiser le projet ni écraser un travail existant sans justification écrite.

## 2. Autonomie

- Décider seul des choix techniques courants et réversibles ; les consigner
  dans `docs/DECISIONS.md` (format ADR court).
- Ne solliciter l'utilisateur que pour : décision métier indispensable, accès
  ou réseau manquant, opération destructive, autorisation externe.
- Ne jamais demander à l'utilisateur d'exécuter un test exécutable par l'agent.
- Une tâche n'est jamais terminée parce que le code est écrit : elle l'est
  quand ses critères d'acceptation sont vérifiés.

## 3. Boucle d'autocorrection (chaque fonctionnalité)

- **A. Analyse** : besoin, fichiers concernés, dépendances, critères
  d'acceptation, risques de régression, découpage en petites tâches.
- **B. Implémentation** : tests pertinents d'abord ou en même temps ;
  conventions existantes ; périmètre minimal.
- **C. Vérification rapide** après chaque modification cohérente :
  tests ciblés (`vendor/bin/pest --filter=…`, `npx vitest run <fichier>`),
  `make typecheck`, `make analyse`, formatage des fichiers modifiés. Ou `make verify-fast`.
- **D. Autocorrection** si échec : lire toute l'erreur et les logs
  (`storage/logs/laravel.log`), trouver la cause racine, corriger, relancer le
  test puis les tests associés.
  - 3 échecs sur la même erreur → changer de stratégie de diagnostic.
  - 5 échecs → analyse élargie (architecture, dépendances, environnement).
  - 8 tentatives réellement distinctes → documenter dans `docs/KNOWN_ISSUES.md`
    et poursuivre les tâches indépendantes.
  - Interdits : répéter une commande sans information nouvelle, masquer une
    erreur, supprimer/affaiblir un test pour le faire passer, désactiver une
    vérification pour contourner une erreur.
- **E. Vérification fonctionnelle** (fonctionnalités avec interface) :
  application démarrée, Playwright (interactions, réseau, console, persistance,
  rechargement, états de chargement/vides/erreur, tailles desktop/tablette/mobile).
- **F. Vérification globale** avant chaque lot : `make verify`
  (lint, types, PHPStan, Pest, Vitest, migrations, build, Playwright, audits)
  puis revue de `git status` / `git diff`. Tout échec → retour à D.

## 4. Commandes

`make help` liste tout. Essentielles : `make setup`, `make up` (`LOCAL=1` sans
Docker), `make dev`, `make test`, `make test-e2e`, `make verify-fast`,
`make verify`, `make doctor`. `DOCKER=1` exécute dans le conteneur `app`.
Les commandes renvoient un code d'échec en cas d'erreur réelle.

## 5. Conventions de code

- PHP : `declare(strict_types=1);` partout, classes `final` par défaut,
  preset Pint `laravel`, PHPStan niveau 8 (Larastan). Pas de `dd/dump`.
- Contrôleurs minces → validation dans des FormRequest → logique métier dans
  des Actions/Services du domaine → autorisations dans des Policies/Gates →
  effets de bord via Événements/Jobs.
- Frontend : TypeScript strict (`noUncheckedIndexedAccess`), `<script setup lang="ts">`,
  imports de type explicites, composants UI shadcn-vue dans
  `resources/js/components/ui` (générés, non lintés), icônes `@lucide/vue`.
- Textes d'interface en français ; code et identifiants en anglais.
- Couleurs, rayons et dimensions : uniquement via les jetons de
  `resources/css/app.css` (voir `docs/DESIGN_SYSTEM.md`). Pas de couleur en dur.
- Tests : Pest (`tests/Feature`, `tests/Unit`, `tests/Arch`), Vitest
  (`resources/js/**/*.test.ts`), Playwright (`tests/e2e`).

## 6. Architecture (résumé — détail dans docs/ARCHITECTURE.md)

- Modules métier sous `app/Domain/<Module>/` (Actions, Models, Policies,
  Events, Jobs, Data…), créés **uniquement quand une phase les implémente**.
  Pas de classes vides ni de couches spéculatives.
- Code transverse technique : `app/Support/`.
- Multi-tenant : un tenant = une organisation possédant plusieurs
  établissements. Toute donnée métier porte `organization_id` (et
  `establishment_id` si pertinent). **Ne jamais faire confiance à un identifiant
  de tenant venant du frontend** : le contexte tenant est résolu côté serveur
  depuis l'utilisateur authentifié et vérifié par autorisation. Chaque module
  métier livre des tests d'isolation inter-organisations et inter-établissements.

## 7. Règles financières (non négociables)

- Jamais de flottant pour un montant : entiers en unité mineure
  (`bigint`) + code devise ISO 4217 ; XOF n'a pas de décimales.
- Arrondis centralisés dans un seul composant (à créer avec le module Sales/Payments).
- Encaissements idempotents (clé d'idempotence), transactions SQL,
  opérations validées immuables, corrections par écritures inverses traçables.
- Ne jamais inventer de règle fiscale ou comptable ; ne jamais prétendre à une
  conformité (SYSCOHADA, fiscalité nationale) sans validation documentée.

## 8. Sécurité et données

- Jamais de secrets, `.env` privés, clés API, mots de passe ou dépendances
  installées dans Git. Vérifier `git status` avant chaque commit.
- Les tests utilisent exclusivement une base dont le nom finit par `_test`
  (garde-fou dans `tests/TestCase.php`). Aucune réinitialisation destructive
  sur une base pouvant contenir des données réelles.
- Pas de déploiement en production, pas de push forcé.

## 9. Mémoire du projet

Mettre à jour à chaque lot significatif, sans duplication :
`docs/PROGRESS.md` (état, tests réellement exécutés, prochaine action),
`docs/DECISIONS.md`, `docs/KNOWN_ISSUES.md`, et la doc thématique concernée.
Toute vérification non exécutée est signalée comme « non vérifiée ».
Ne jamais inventer un résultat de test.
