# Décisions techniques (ADR courts)

Format : contexte → décision → conséquences. Les plus récentes en bas.

## ADR-001 — Squelette Laravel officiel sans starter kit (2026-12-14)
Le starter kit Vue officiel embarque authentification, passkeys, 2FA et un
outillage `vite-plus`/oxlint qui ne correspond pas à la stack demandée
(ESLint, Prettier, Vite standard). **Décision** : squelette `laravel/laravel`
(Laravel 13) + intégration manuelle Inertia v3 / Vue 3 / TypeScript ;
composants shadcn-vue repris unitairement. L'authentification sera conçue en
phase 1 avec Identity/Tenancy.

## ADR-002 — PHP 8.3 comme plateforme de référence (2026-12-14)
L'environnement d'exécution disponible fournit PHP 8.3.6. Pest 5 exige PHP 8.4.
**Décision** : `php ^8.3`, `config.platform.php = 8.3.6` (fichier de verrouillage
compatible 8.3), Pest 4.7. Montée en 8.4 / Pest 5 à planifier séparément.

## ADR-003 — Vite standard plutôt que vite-plus (2026-12-14)
Le squelette Laravel de décembre 2026 remplace `vite` par `vite-plus`.
**Décision** : `vite` 8 officiel + ESLint/Prettier, conformément au cahier
des charges. `laravel-vite-plugin` 3 est compatible Vite 8.

## ADR-004 — TypeScript 6.0 (2026-12-14)
TypeScript 7 est disponible mais `typescript-eslint` 8.75 exige `<6.1`.
**Décision** : `typescript ~6.0.3`. Réévaluer quand typescript-eslint supportera la 7.

## ADR-005 — Résolution explicite des pages Inertia (2026-12-14)
**Décision** : `import.meta.glob('./pages/**/*.vue')` dans `app.ts` plutôt que
le plugin `@inertiajs/vite` (moins de magie, pas de SSR nécessaire à ce stade).

## ADR-006 — Base de test PostgreSQL réelle (2026-12-14)
SQLite masquerait des différences (types, contraintes, futur RLS).
**Décision** : tests Feature sur PostgreSQL `restogest_test` + garde-fou de
nommage `_test`.

## ADR-007 — Redis pour cache, sessions et files (2026-12-14)
**Décision** : `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` = `redis`
en développement ; tableaux en mémoire / `sync` en test, sauf tests Redis explicites.

## ADR-008 — Point de santé `/health` (2026-12-14)
**Décision** : JSON minimal (`ok`/`down` par service, 200/503), détails
d'erreur uniquement dans les logs serveur. `/up` (Laravel) reste disponible.

## ADR-009 — Deux types de commits et sauvegarde (2026-12-14)
**Décision** : commits intermédiaires `[WIP]` autorisés quand des
vérifications sont impossibles (vérifications restantes documentées), commits
de validation uniquement phase validée (voir CLAUDE.md §9).

## ADR-010 — Sélection automatique du navigateur Playwright (2026-12-14)
**Décision** : `scripts/browser.mjs` choisit `PLAYWRIGHT_CHROMIUM_EXECUTABLE`,
sinon le navigateur Playwright s'il est présent, sinon Chrome système, et
vérifie par un lancement réel. Utilisé par `playwright.config.ts` et `make doctor`.

## ADR-011 — CI comme environnement de validation complémentaire (2026-12-14)
**Décision** : un job `composer` génère `composer.lock` s'il manque (artefact
`composer-lock` réutilisé par les jobs PHP et à committer), sinon le valide.
Permissions `contents: read` uniquement, aucun secret.

## ADR-012 — PHPStan hors fichiers de tests Pest (2026-12-14)
PHPStan ne résout pas le `$this` lié par Pest dans les closures.
**Décision** : analyser `app`, `config`, `database`, `routes`, `bootstrap/app.php`
et `tests/TestCase.php` ; les tests sont couverts par leur exécution.

## ADR-013 — GitHub Actions comme environnement de validation PHP (2026-12-15)
Packagist est inaccessible depuis l'environnement de l'agent.
**Décision** : la CI est l'environnement de référence pour Pest, Larastan,
migrations et Playwright contre l'application ; l'agent lit check-runs et
journaux via `scripts/ci-status.sh`. Les vérifications locales possibles
(frontend, Pint) sont faites avant chaque exécution distante.

## ADR-014 — Connexions MySQL/MariaDB retirées (2026-12-15)
**Décision** : `config/database.php` ne garde que sqlite, pgsql et sqlsrv du
squelette ; le projet cible PostgreSQL uniquement.

## ADR-015 — composer.lock amorcé par GitHub Actions (2026-12-15)
**Décision** : workflow manuel temporaire (permissions de job `contents: write`,
`actions: read`, branche de confiance `main` uniquement) reprenant l'artefact
CI, poussant **uniquement** `composer.lock` sur `automation/composer-lock` ;
vérification du commit par l'agent puis avance rapide sur `main`. Workflow
retiré après usage ; la CI exige désormais le lockfile.

## ADR-016 — Cache Composer reconstitué depuis Git (environnement de l'agent) (2026-12-15)
Les archives de paquets (API GitHub, codeload) sont refusées par le proxy ;
`git` sur github.com est autorisé. L'installation « source » diffère des
archives (ex. `laravel/pint` apporte un dossier `app/` exclu de ses archives,
ce qui cassait un test d'architecture). **Décision** : `scripts/seed-composer-cache.sh`
reconstitue chaque archive par `git archive` (exclusions `export-ignore`
appliquées) au commit exact du lock, puis `composer install --prefer-dist`.

## ADR-017 — Authentification Laravel native, sans paquet supplémentaire (2026-12-15)
Laravel Fortify aurait nécessité un nouveau `composer.lock` (Packagist
inaccessible à l'agent). **Décision** : briques natives du framework (garde de
session, `Password` broker, `MustVerifyEmail`, `RateLimiter`, URL signées),
contrôleurs dans `app/Http/Controllers/Auth`. Fonctionnalités équivalentes,
aucune dépendance ajoutée.

## ADR-018 — RBAC maison, permissions déclarées en code (2026-12-15)
**Décision** : énumérations `Permission`/`RoleKey` synchronisées en base par
migration ; un rôle par appartenance ; portée « organisation » ou
« établissements » ; rangs pour la délégation. Plus simple et plus vérifiable
qu'un paquet générique (spatie/laravel-permission) pour un contexte
multi-tenant strict. Rôles personnalisés : évolution future.

## ADR-019 — Identifiants publics ULID (2026-12-15)
**Décision** : clé primaire `bigint` interne, colonne `ulid` utilisée dans les
URL (`HasPublicUlid`). L'identifiant ne donne jamais accès : les liaisons de
route sont restreintes au contexte tenant.

## ADR-020 — Boîte aux lettres de développement (2026-12-15)
Docker Hub étant inaccessible (Mailpit impossible ici), **décision** : transport
`devbox` qui enregistre les messages en JSON dans `storage/app/devbox`,
consultables sur `/_dev/mailbox` (routes enregistrées seulement en `local` et
`testing`, transport refusé en production). Utilisé par les tests navigateur
(vérification d'e-mail, invitation, réinitialisation).

## ADR-021 — Fichiers privés servis par routes autorisées (2026-12-15)
**Décision** : avatars et logos sur le disque `local` (hors `public/`), chemins
cloisonnés par utilisateur/organisation, servis par des routes vérifiant
l'appartenance active (404 sinon).

## ADR-022 — Paramètres d'établissement en colonnes typées (2026-12-15)
**Décision** : services, gestion des tables/stocks, affichage TTC/HT sont des
colonnes de `establishments` (contraintes `CHECK`), pas une table clé-valeur.

## ADR-023 — Serveur PHP intégré direct pour Playwright (2026-12-15)
`php artisan serve` lance des processus qui survivent à l'arrêt et bloquaient
la fin de Playwright. **Décision** : `php -S` avec le routeur de Laravel depuis
`public/` ; base dédiée `restogest_e2e_test` réinitialisée par
`tests/e2e/global-setup.ts` (garde-fou `_test`).

## ADR-024 — Limite d'authentification configurable (2026-12-15)
**Décision** : `RESTOGEST_AUTH_RATE_LIMIT` (10/min/IP par défaut) relevée
uniquement pour les tests navigateur parallèles ; la limite de 5 tentatives
par compte reste active partout et est testée par Pest.

## ADR-025 — Nom commercial NABA RESTO et identité visuelle (2026-12-16)

- Contexte : directive utilisateur (nom « naba resto », éditeur ECOM TOUCH,
  refonte premium).
- Décision : nom affiché NABA RESTO partout (interface, e-mails, erreurs,
  docs) ; identifiants techniques inchangés (`restogest` : dépôt, bases,
  config `restogest.*`, domaine) pour ne rien casser. Identité : émeraude nuit,
  or, terre cuite, indigo ; Bricolage Grotesque pour les titres ; bande tissée
  comme signature. Page d'accueil : ticket de caisse en XOF comme visuel
  principal, séparation explicite « disponible / en préparation » pour ne rien
  promettre d'inexistant, mention « sans certification fiscale à ce jour ».
- Conséquences : jetons ajoutés dans `app.css` (voir `DESIGN_SYSTEM.md`).

## ADR-026 — Super administration séparée, 2FA TOTP interne (2026-12-16)

- L'espace `/super-admin` a sa propre identité visuelle (indigo nuit et or).
  Il est réservé à `users.is_platform_admin`, et la double authentification
  y est obligatoire.
- La TOTP (RFC 6238) est implémentée dans `App\Support\Security\Totp`, car
  aucun paquet n'est installable sans Packagist. Elle est testée sur les
  vecteurs officiels de la RFC. Le QR code est généré dans le navigateur
  (paquet npm `qrcode`).
- Un administrateur de plateforme n'a aucun accès implicite aux données d'une
  organisation. Il ne voit le détail qu'avec un accès support temporaire,
  motivé, limité à 2 h et journalisé.

## ADR-027 — Offres versionnées, contrats figés (2026-12-16)

- Un abonnement copie les conditions de l'offre (`subscriptions.terms`,
  jsonb). Modifier une offre incrémente sa version sans toucher aux contrats
  en cours. Appliquer la nouvelle version à un contrat est une action
  explicite et journalisée.
- Aucun tarif n'est fixé : les quatre offres de démonstration ont des prix
  `null`.
- Quotas : rien n'est jamais supprimé lors d'une réduction. Seules les
  créations sont bloquées (`QuotaGuard`, côté serveur).
- Aucun paiement réel : un renouvellement est un enregistrement administratif.

## ADR-028 — CMS par document JSON versionné (2026-12-16)

- `site_revisions` garantit un seul brouillon et une seule version publiée
  (index uniques partiels). Les versions précédentes sont archivées et
  restaurables.
- Source unique des tarifs : le site lit directement les offres. Le CMS ne
  stocke aucun prix.
- Témoignages : l'attestation d'authenticité est obligatoire. Les liens sont
  filtrés (pas de `javascript:`). Les pages libres sont en texte brut.

## ADR-029 — Paramètres de plateforme et SMTP administrés (2026-12-16)

- `platform_settings` stocke les paramètres par groupe (jsonb), avec les
  secrets chiffrés (`encrypted:array`). Les secrets ne sont jamais renvoyés à
  l'interface.
- SMTP Hostinger : `smtps` (TLS implicite) sur le port 465. Le mode sandbox
  est activé par défaut : les messages passent par le transport `devbox` et
  sont journalisés dans `mail_logs`. Le mailer est configuré au démarrage
  (`PlatformMailConfigurator`), sauf en environnement de test.
- Le mode maintenance repose sur le middleware `PlatformMaintenance`,
  réversible depuis l'interface. La connexion, la 2FA, `/super-admin` et
  `/health` restent accessibles.
- Les contrôleurs du super admin valident leurs formulaires en ligne
  (`$request->validate`) pour rester concis. Les règles métier restent dans
  les services de domaine.

## ADR-030 — Catalogue multi-tenant et fiscalité sans règle implicite (2026-12-16)

- Toutes les tables du catalogue portent `organization_id`. Des clés
  étrangères composites `(organization_id, id)` rendent impossible, en base,
  une référence vers une catégorie, une taxe ou un groupe d'une autre
  organisation. Les liaisons de route sont restreintes au contexte, et un
  identifiant étranger renvoie 404.
- Les taux de taxe sont des entiers en points de base, saisis par le
  restaurateur. Aucun taux national n'est prérempli. Le calcul de taxe et
  l'arrondi seront centralisés avec le module Ventes (P5).
- L'import CSV est atomique : la moindre erreur annule tout, avec un rapport
  par ligne. Le quota de produits est vérifié avant écriture.
