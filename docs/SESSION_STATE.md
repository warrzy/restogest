# État de session (reprise automatique)

> À lire au démarrage de chaque session, juste après CLAUDE.md. Mis à jour à chaque lot.

- **Mis à jour** : 2026-12-14 17:20 (Europe/Paris)
- **Branche** : `main`
- **Dernier commit** : voir `git log -1` — lot « environnement et boucles de
  vérification » `[WIP]`, après `8ecaf1b` (bootstrap `[WIP]`)
- **Sur GitHub** : **non** — dépôt distant vide (`git ls-remote origin` → aucune
  référence). Push refusé par le contrôle des actions de la session (KI-005).
  Sauvegarde : archive ZIP fournie à l'utilisateur.
- **Phase en cours** : 0 (socle technique) — **non validée**

## Dernière tâche terminée

Diagnostic d'environnement (`docs/ENVIRONMENT.md`), détection réelle du
navigateur Playwright, commandes `verify-fast` (ciblée sur les fichiers
modifiés), `verify-backend`, `verify-frontend`, `verify-e2e`, `quality`,
`report`, `browser` ; CI avec génération de `composer.lock` ; règles de
commits WIP/validation ; spécification phase 1 et modèle multi-tenant.

## Tâches restantes (phase 0)

1. Pousser `main` sur GitHub (après approbation) et vérifier `git ls-remote origin`.
2. Obtenir les dépendances PHP : domaines Packagist autorisés **ou** CI
   (artefact `composer-lock` à committer).
3. `cp .env.example .env && php artisan key:generate && make migrate`.
4. `make report` jusqu'à 0 échec et 0 non exécutée ; corriger (boucle D).
5. Captures desktop/tablette/mobile ; commit de validation de la phase 0.

## Erreurs rencontrées et solutions déjà essayées

| Erreur | Essais | Résultat |
| --- | --- | --- |
| `repo.packagist.org` 403 | Réessai après plusieurs minutes ; lecture des règles proxy | Toujours bloqué — ne pas contourner ; attendre l'autorisation |
| `codeload.github.com` 403 | Constat unique | Bloqué |
| Docker Hub 403 | `docker pull redis:7-alpine` | Bloqué → services locaux |
| `cdn.playwright.dev` 403 | `npx playwright install chromium` | Bloqué → Chrome système (résolu) |
| `git push origin main` refusé (contrôle de session) | 1 tentative | Ne pas réessayer sans approbation explicite |
| API GitHub `/actions` 403 | 1 lecture | Tester l'API check-runs après le premier push |
| `actionlint` (installation pip) refusé par le contrôle de session | 1 tentative | Abandonné ; YAML validé par analyse |
| `array_all` (PHP 8.4) | Remplacé par `in_array(false, array_column(...))` | Corrigé |
| Locale `en` par défaut sans `.env` | Défauts `fr` dans `config/app.php` | Corrigé |

## Dépendances manquantes

`vendor/` et `composer.lock` (Packagist). Extension PHP `bcmath` absente
localement (non bloquant).

## Tests

- **Réussis (2026-12-14)** : vue-tsc ; ESLint ; Prettier ; Vitest 8/8 ;
  build Vite ; `npm audit --omit=dev` (0) ; `composer validate --no-check-lock` ;
  lancement réel de Chrome via Playwright ; `make up LOCAL=1` ;
  `scripts/db-setup.sh` (idempotent) ; `make verify-fast` ;
  `make verify-frontend` ; `make report` (7 réussies, 7 non exécutées) ;
  `php -l` sur tous les fichiers PHP ; `bash -n` sur les scripts ;
  `docker compose config` ; YAML de la CI.
- **Échoués** : aucun parmi les tests exécutables.
- **Non exécutés** : Pest, PHPStan, Pint, migrations Laravel, Playwright E2E,
  audit Composer, conteneurs Docker, CI GitHub Actions.

## Prochaine commande pertinente

```bash
make doctor && git ls-remote origin
# si Packagist accessible :
composer update --no-interaction && cp -n .env.example .env && php artisan key:generate && make report
```

## Prochaine action de développement

Valider la phase 0 (étapes ci-dessus), puis démarrer la phase 1 selon
`docs/PHASE1_SPEC.md` après validation des points métier listés.
