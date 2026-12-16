# Problèmes connus

Tableau complet de l'environnement : `docs/ENVIRONMENT.md`.

## KI-001 — Packagist inaccessible depuis l'environnement de l'agent (contourné)
`repo.packagist.org` est refusé (HTTP 403) par le proxy réseau de la session.
`codeload.github.com` (archives des paquets) l'est aussi. Pas de `vendor/` ni
de `composer.lock` : Laravel ne démarre pas ; Pest, PHPStan, Pint, migrations
et Playwright ne peuvent pas s'exécuter localement.
**Contournement en place** : `composer.lock` versionné + `scripts/seed-composer-cache.sh`
(archives reconstituées depuis les dépôts Git officiels) → `composer install`
local fonctionne. Seul `composer audit` reste impossible en local (vérifié en CI).
**Solutions historiques** : autoriser ces domaines, ou laisser la CI générer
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

## KI-005 — Push GitHub (RÉSOLU le 2026-12-15)
Autorisation explicite de l'utilisateur ; `git push origin main` fonctionne
(avance rapide uniquement).

## KI-006 — Résultats GitHub Actions (RÉSOLU le 2026-12-15)
Les check-runs et les journaux de jobs sont lisibles via `gh api` :
`scripts/ci-status.sh HEAD --wait`.

## KI-007 — Artefacts GitHub Actions non téléchargeables par l'agent (CONTOURNÉ le 2026-12-15)
Le téléchargement d'un artefact redirige vers `*.blob.core.windows.net`,
refusé par le proxy. `composer.lock` est généré en CI (artefact
`composer-lock`) mais ne peut pas être récupéré par l'agent pour être versionné.
**Solutions** : l'utilisateur télécharge l'artefact depuis l'onglet Actions et
le joint à la conversation ; ou autorisation de Packagist (l'agent génère
alors le lock localement). Tant que le lock n'est pas versionné, chaque
exécution CI résout les dépendances à nouveau (résultats non strictement reproductibles).
**Résolution** : workflow temporaire `bootstrap-lock` (désormais retiré) ayant
poussé `composer.lock` sur `automation/composer-lock`, vérifié puis intégré à
`main` en avance rapide. La branche `automation/composer-lock` est conservée
(aucune suppression de branche sans accord).

## KI-008 — Interface de plateforme absente (super administrateur)
`users.is_platform_admin` existe mais aucune interface de plateforme n'est
livrée en phase 1. La désactivation globale d'un compte se fait aujourd'hui en
base (`users.deactivated_at`) ; elle est appliquée immédiatement par
`EnsureUserIsActive` (testé). Une console de plateforme est à prévoir.

## KI-009 — Pages d'erreur hors système de design
`resources/views/errors/*.blade.php` sont autonomes (sans Vite, pour rester
affichables même si le build manque) et reprennent en dur les valeurs des
jetons de couleur.

## KI-010 — Préproduction non joignable depuis l'agent (2026-12-16)

- Catégorie : restriction réseau / accès.
- Constat : `preprod.restogestpro.com` ne se résout pas dans l'environnement de
  l'agent ; aucun identifiant SSH vers 147.79.118.212.
- Contournement : déploiement par GitHub Actions (`deploy-preprod.yml`), inactif
  tant que les secrets `PREPROD_SSH_*` et l'enregistrement DNS ne sont pas
  fournis (voir `docs/DEPLOYMENT.md`).

## KI-011 — Avis de sécurité Symfony du 2026-12-16 (résolu)

- La CI (`composer audit`) a signalé des avis sur `symfony/http-kernel` et
  `symfony/mailer` 7.4.26 (sévérité jusqu'à haute).
- Résolu : `composer-update.yml` (résolution dans GitHub Actions) → Symfony
  7.4.27, intégré en avance rapide (`fb49c40`), Pest 82/82 en local.
- Attention : un commit portant `[skip ci]` ne déclenche pas la CI ; toujours
  pousser ensuite un commit sans ce marqueur pour la faire tourner.
