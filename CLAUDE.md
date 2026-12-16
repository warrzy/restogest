# CLAUDE.md — Instructions permanentes du projet RestoGest

RestoGest est un SaaS de gestion de restaurants (marché francophone et
ouest-africain). Monolithe modulaire Laravel + Vue 3/Inertia, PostgreSQL
partagé multi-tenant, Redis. Interface et documentation en français.

## 1. Démarrage de chaque session (obligatoire)

1. Lire ce fichier, puis **`docs/AUTONOMOUS_TASKS.md`** (activité de l'agent
   principal, verrous partagés avec l'automatisation de supervision), puis
   **`docs/SESSION_STATE.md`** (état de reprise : dernier
   commit, tâches, erreurs et solutions déjà essayées, prochaine commande),
   puis `docs/PROGRESS.md` (phase, tâches, blocages, prochaine action).
2. Consulter selon le besoin : `docs/ARCHITECTURE.md`, `docs/DECISIONS.md`,
   `docs/KNOWN_ISSUES.md`, `docs/BUSINESS_RULES.md`, `docs/TESTING.md`.
3. `git status`, `git log --oneline -15` : identifier le travail existant.
4. `make doctor` : vérifier l'environnement (services, dépendances, .env).
5. Agent principal : passer sa ligne à « actif jusqu'à <date> » dans
   `docs/AUTONOMOUS_TASKS.md` avant de modifier le dépôt, « inactif » à la fin.
6. Reprendre à la « Prochaine action » de `docs/PROGRESS.md`. Ne jamais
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
- **C. Boucle rapide** après chaque modification cohérente : `make verify-fast`
  (détecte les fichiers modifiés, exécute syntaxe, style, types et uniquement
  les tests liés). Tests ciblés manuels : `vendor/bin/pest --filter=…`,
  `npx vitest run <fichier>`.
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
- **Classer chaque erreur avant d'agir** (voir le tableau du §3 bis) ; une
  restriction réseau n'est jamais retentée à l'identique.
- **Boucle intermédiaire** après une fonctionnalité : `make verify-backend`
  et/ou `make verify-frontend`, puis `make verify-e2e` si elle a une interface.
- **E. Vérification fonctionnelle** (fonctionnalités avec interface) :
  application démarrée, Playwright (interactions, réseau, console, persistance,
  rechargement, états de chargement/vides/erreur, tailles desktop/tablette/mobile).
- **F. Boucle complète** avant chaque lot : `make verify` (arrêt au premier
  échec, backend et frontend en parallèle) ou `make report` (toutes les
  vérifications + rapport consolidé `storage/reports/latest.md`), puis revue
  de `git status` / `git diff`. Tout échec → retour à D. Une vérification
  impossible est « non exécutée », jamais « réussie ».

## 3 bis. Diagnostic : classer l'erreur

| Catégorie | Indices typiques | Conduite |
| --- | --- | --- |
| Développement | test en échec, exception applicative, erreur de type, lint | Corriger le code (boucle D) |
| Configuration | `.env`, `APP_KEY`, mauvais identifiants (`28P01`, `WRONGPASS`), port | Corriger la configuration ; ne pas modifier le code pour masquer |
| Dépendance manquante | `Class not found`, `Cannot find module`, extension PHP absente, `vendor/` absent | Installer via le gestionnaire officiel ; si l'installation échoue, reclasser |
| Restriction réseau | HTTP 403 du proxy, `Could not resolve host`, délai réseau | **Une seule tentative** ; consigner dans `docs/ENVIRONMENT.md`/`SESSION_STATE.md` ; utiliser un hôte autorisé servant officiellement la même ressource ou la CI ; sinon regrouper la demande d'autorisation ; poursuivre les tâches indépendantes |
| Permission | `Permission denied`, `EACCES`, action refusée par le contrôle de session | Ne pas contourner ; ajuster propriétaire/mode si c'est notre fichier, sinon demander l'autorisation |
| Infrastructure | service arrêté, `Connection refused`, disque/mémoire | `make doctor`, `make up` ; redémarrer le service concerné |

`scripts/lib/common.sh` (`classify_error`) applique ce classement aux journaux
de `make report` sur le VPS. Pour la CI : `scripts/ci-status.sh [commit] --wait`
affiche l'état des jobs et la fin des journaux en échec.

## 4. Commandes

`make help` liste tout. Essentielles : `make setup`, `make up` (`LOCAL=1` sans
Docker), `make dev`, `make doctor`, `make browser`, `make quality`,
`make verify-fast`, `make verify-backend`, `make verify-frontend`,
`make verify-e2e`, `make verify`, `make report`. `DOCKER=1` exécute dans le conteneur `app`.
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

## 9. Commits et sauvegarde

Deux types de commits, à distinguer explicitement :

- **Commit intermédiaire (WIP)** — autorisé même si certaines vérifications
  sont impossibles. Titre suffixé `[WIP]` ; le message liste les vérifications
  réussies et celles restant à faire (aussi dans `docs/SESSION_STATE.md`).
  Sert à sauvegarder et reprendre : ne pas attendre la fin d'une phase pour
  sauvegarder. Les vérifications exécutables doivent tout de même passer.
- **Commit de validation** — uniquement quand les critères d'acceptation de la
  phase sont satisfaits, tous les tests obligatoires réussis (`make report`
  sans échec ni vérification non exécutée) et aucun blocage critique ouvert.
  Titre sans `[WIP]`, référence de la phase (ex. `feat: phase 0 validée`).

Pousser sur `main` uniquement en avance rapide (jamais de push forcé) et
vérifier la présence du commit sur GitHub (`git ls-remote origin`). Un commit
local n'est jamais présenté comme une sauvegarde distante ; si le push est
impossible, produire une archive (`git archive`) sans secrets ni dépendances.
CI distante : au plus 5 exécutions par lot, après les vérifications locales
possibles ; une CI n'est réussie que si son résultat a été consulté.

## 10. Mémoire du projet

Mettre à jour à chaque lot, sans duplication : `docs/SESSION_STATE.md`
(reprise automatique), `docs/PROGRESS.md` (état, tests réellement exécutés, prochaine action),
`docs/DECISIONS.md`, `docs/KNOWN_ISSUES.md`, et la doc thématique concernée.
Toute vérification non exécutée est signalée comme « non vérifiée ».
Ne jamais inventer un résultat de test.
