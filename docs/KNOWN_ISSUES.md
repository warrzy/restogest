# Problèmes connus

Tableau complet de l'environnement : `docs/ENVIRONMENT.md`.

## KI-001 — Packagist inaccessible depuis l'environnement de l'agent (bloquant)
`repo.packagist.org` est refusé (HTTP 403) par le proxy réseau de la session.
`codeload.github.com` (archives des paquets) l'est aussi. Pas de `vendor/` ni
de `composer.lock` : Laravel ne démarre pas ; Pest, PHPStan, Pint, migrations
et Playwright ne peuvent pas s'exécuter localement.
**Solutions** : autoriser ces domaines, ou laisser la CI générer
`composer.lock` (artefact `composer-lock`) et exécuter les tests — ce qui
suppose le push (KI-005).

## KI-002 — Docker Hub inaccessible depuis l'environnement de l'agent
`registry-1.docker.io` refusé : `docker-compose.yml` validé syntaxiquement
seulement. Services locaux utilisés (`make up LOCAL=1`).

## KI-003 — Navigateur Playwright non téléchargeable (résolu par contournement autorisé)
`cdn.playwright.dev` refusé ; la révision attendue par Playwright 1.66
(`chromium-1259`) est absente. `scripts/browser.mjs` sélectionne
automatiquement Chrome système et effectue un vrai lancement
(`make browser`, inclus dans `make doctor` et `make verify-e2e`).

## KI-004 — Vulnérabilités modérées dans les dépendances de développement npm
`@vue/test-utils` → `js-beautify` → `glob`/`minimatch` (5 alertes modérées,
outillage de test uniquement). Le correctif proposé rétrograde
`@vue/test-utils`. `make verify` audite les dépendances de production
(`--audit-level=high`) : 0 vulnérabilité.

## KI-005 — Push GitHub refusé par le contrôle des actions de la session
Les droits GitHub sont suffisants (admin), mais `git push origin main` a été
refusé par le contrôle automatique des actions de la session de l'agent.
Le travail n'existe que localement et dans l'archive ZIP fournie à
l'utilisateur. **Solution** : approbation explicite du push par l'utilisateur.

## KI-006 — Résultats GitHub Actions illisibles par l'agent
Le proxy refuse les chemins `/actions` de l'API GitHub. À tester après le
premier push : l'API des « check runs » du commit. À défaut, l'utilisateur
consulte l'onglet Actions.
