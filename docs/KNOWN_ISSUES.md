# Problèmes connus

## KI-001 — Packagist inaccessible depuis l'environnement de l'agent (bloquant)
`repo.packagist.org` est refusé (HTTP 403) par le proxy réseau de la session
de travail. `composer install` est impossible : pas de `vendor/`, pas de
`composer.lock`. Conséquence : Laravel ne peut pas démarrer et Pest, PHPStan,
Pint, migrations, tests navigateur ne peuvent pas s'exécuter.
**Action** : autoriser `repo.packagist.org` et `packagist.org` dans les
paramètres réseau de la session, puis `composer update` (génère le lock) et
`make verify`.

## KI-002 — Docker Hub inaccessible depuis l'environnement de l'agent
`registry-1.docker.io` refusé : `docker-compose.yml` est validé
syntaxiquement (`docker compose config`) mais les conteneurs n'ont pas été
démarrés. Les services locaux (`make up LOCAL=1`) sont utilisés à la place.

## KI-003 — Navigateurs Playwright non téléchargeables dans l'environnement de l'agent
`cdn.playwright.dev` refusé. Contournement documenté : Chrome système via
`PLAYWRIGHT_CHROMIUM_EXECUTABLE=/usr/bin/google-chrome`. En CI, installation normale.

## KI-004 — Vulnérabilités modérées dans les dépendances de développement npm
`@vue/test-utils` → `js-beautify` → `glob`/`minimatch` (5 alertes modérées,
outillage de test uniquement, aucune en production). Le correctif proposé
rétrograde `@vue/test-utils`. Suivre une nouvelle version de `js-beautify`.
`make verify` audite uniquement les dépendances de production (`--audit-level=high`).
