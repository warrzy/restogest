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
