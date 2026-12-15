# État de session (reprise automatique)

> À lire au démarrage de chaque session, juste après CLAUDE.md. Mis à jour à chaque lot.

- **Mis à jour** : 2026-12-15 (Europe/Paris)
- **Branche** : `main`, suivie de `origin/main`
- **Dernier commit** : voir `git log -1` (documentation, `[skip ci]`) ; dernier
  commit vérifié par la CI : `f4e9119` — **CI entièrement verte**
- **Sur GitHub** : oui, poussé en avance rapide (vérifier : `git ls-remote origin`)
- **Phase en cours** : 0 — **vérifiée en CI, non clôturée** : `composer.lock`
  n'est pas encore versionné (KI-007)

## Dernière tâche terminée

Boucle CI (5 exécutions sur 5 du lot) : corrections Pint (strict types),
suite Unit versionnée, garde-fou des bases parallèles, config MySQL inutile
retirée (Larastan), `withoutVite()` dans les tests, cast `APP_URL`.
Scripts VPS (`install-dev`, `update-dev`, `verify-dev`, `backup-dev`),
`docs/VPS_SETUP.md`, `scripts/ci-status.sh`, classement des erreurs (CLAUDE.md §3 bis).

## Tâches restantes (phase 0)

1. Versionner `composer.lock` : artefact `composer-lock` de l'exécution
   https://github.com/warrzy/restogest/actions/runs/49507064613 (fourni par
   l'utilisateur), ou génération locale si Packagist est autorisé.
2. Après versionnement : une exécution CI de contrôle (doit utiliser
   `composer install` sur le lock), puis commit de validation
   `feat: phase 0 validée` et passage à la phase 1 (`docs/PHASE1_SPEC.md`).

## Erreurs rencontrées et solutions

| Erreur | Catégorie | Solution | État |
| --- | --- | --- | --- |
| `repo.packagist.org`, `codeload.github.com` 403 | Restriction réseau | CI GitHub comme environnement PHP | Contourné par la CI (autorisé) |
| Docker Hub 403 | Restriction réseau | Services locaux | Non bloquant |
| `cdn.playwright.dev` 403 | Restriction réseau | Chrome système (`scripts/browser.mjs`) | Résolu |
| Artefacts CI (`*.blob.core.windows.net`) 403 | Restriction réseau | Téléchargement par l'utilisateur | Ouvert (KI-007) |
| Push refusé (14/12) | Permission | Autorisation explicite | Résolu |
| `post-update-cmd` sans `vendor/` en CI | Configuration | `--no-scripts` | Résolu |
| `tests/Unit` absent (dossier vide non versionné) | Développement | `tests/Unit/SystemHealthTest.php` | Résolu |
| Pint : `declare_strict_types` sur le squelette | Développement | Pint 1.32.4 officiel (dépôt GitHub) en local | Résolu |
| Garde-fou refusant `restogest_test_test_N` (Pest parallèle) | Développement | Regex `_test(_test_\d+)?$` | Résolu |
| Larastan : `Pdo\Mysql` (PHP 8.5) | Configuration | Connexions MySQL/MariaDB retirées | Résolu |
| Larastan : `rtrim(bool|string)` | Développement | Cast `(string)` | Résolu |
| `ViteManifestNotFoundException` dans Pest | Configuration | `withoutVite()` dans `TestCase` | Résolu |

## Dépendances manquantes (local)

`vendor/` (Packagist bloqué) : Pest, Larastan, migrations Laravel et Playwright
contre l'application ne tournent qu'en CI. Pint disponible localement :
`php /opt/tools/pint/builds/pint` (dépôt officiel `laravel/pint`, tag v1.32.4,
hors dépôt du projet ; à recloner si l'environnement est réinitialisé).

## Tests

- **Réussis en CI (`f4e9119`)** : composer validate ; Pint (33 fichiers) ;
  Larastan niveau 8 (0 erreur) ; audit Composer (0) ; migrations
  fresh → reset → migrate ; Pest 17 tests / 60 assertions (Unit, Feature
  PostgreSQL + Redis, Arch) en parallèle ; ESLint ; Prettier ; vue-tsc ;
  Vitest 8/8 ; build Vite ; audit npm production (0) ; Playwright 15/15
  (desktop, tablette, mobile).
- **Réussis en local** : frontend complet, Pint, `make up LOCAL=1`,
  `make browser`, `install-dev.sh` étapes `user` + `postgres` (2 passages),
  `backup-dev.sh --db-only`.
- **Échoués** : aucun.
- **Non exécutés** : `make verify`/`make report` complets en local (pas de
  `vendor/`) ; installation VPS complète (systemd, réseau) ; conteneurs Docker.

## Prochaine commande pertinente

```bash
git pull --ff-only && ./scripts/ci-status.sh HEAD
# composer.lock reçu : cp <fichier> composer.lock && composer validate --strict --no-check-publish && git add composer.lock
```

## Prochaine action de développement

Versionner `composer.lock`, contrôle CI, commit de validation de la phase 0,
puis phase 1 (Identity + Tenancy) selon `docs/PHASE1_SPEC.md`.
