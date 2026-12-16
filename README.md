# NABA RESTO

Logiciel SaaS de gestion de restaurants pour le marché francophone et
ouest-africain : caisse, salle, cuisine, stocks, paiements (espèces, carte,
Mobile Money, XOF), multi-établissements.

> Projet en développement (phase 0 : socle technique). Aucune conformité
> fiscale ou certification n'est revendiquée.

## Stack

Laravel 13 · PHP 8.3 · PostgreSQL 16 · Redis 7 · Inertia.js 3 · Vue 3 ·
TypeScript (strict) · Tailwind CSS 4 · shadcn-vue · Lucide · Vite 8 ·
Pest · Pint · PHPStan/Larastan · ESLint · Prettier · Vitest · Playwright ·
Docker Compose · GitHub Actions.

## Prérequis

PHP 8.3+ (extensions `pdo_pgsql`, `redis`, `intl`, `mbstring`, `zip`),
Composer 2, Node.js 22.12+, et soit Docker, soit PostgreSQL 16 + Redis 7 locaux.

## Démarrage

```bash
make up          # PostgreSQL + Redis via Docker (make up LOCAL=1 : services locaux)
make setup       # dépendances, .env, clé, migrations, build
make dev         # http://localhost:8000 (Laravel + file d'attente + Vite)
make doctor      # diagnostic de l'environnement
```

Pile entièrement conteneurisée : `docker compose --profile app up -d`, puis
`make setup DOCKER=1`.

## Démonstration (développement uniquement)

```bash
php artisan migrate && php artisan db:seed --class=DemoSeeder
cat storage/app/private/demo-credentials.json   # e-mails et mots de passe générés
```

Profils : propriétaire, administrateur, responsable (Ouaga 2000), caissier
(Koulouba), comptable, cuisinier (Bobo) du « Groupe Saveurs », propriétaire du
« Baobab », et `multi@restogest.test` présent dans les deux organisations.
Les e-mails envoyés en développement sont visibles sur `/_dev/mailbox`.

## Qualité

```bash
make verify-fast   # vérifications rapides
make verify        # validation complète d'un lot, arrêt au premier échec
make report        # toutes les vérifications + rapport consolidé (storage/reports/latest.md)
make help          # toutes les commandes
```

## Documentation

- [CLAUDE.md](CLAUDE.md) — règles permanentes de développement
- [docs/SESSION_STATE.md](docs/SESSION_STATE.md) — état de reprise de session
- [docs/PROGRESS.md](docs/PROGRESS.md) — état d'avancement
- [docs/ENVIRONMENT.md](docs/ENVIRONMENT.md) — diagnostic de l'environnement
- [docs/PHASE1_SPEC.md](docs/PHASE1_SPEC.md) — spécification de la phase 1
- [docs/PERMISSIONS.md](docs/PERMISSIONS.md) — rôles et matrice des permissions
- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), [docs/ROADMAP.md](docs/ROADMAP.md),
  [docs/DECISIONS.md](docs/DECISIONS.md), [docs/KNOWN_ISSUES.md](docs/KNOWN_ISSUES.md),
  [docs/TESTING.md](docs/TESTING.md), [docs/DATABASE.md](docs/DATABASE.md),
  [docs/BUSINESS_RULES.md](docs/BUSINESS_RULES.md), [docs/DESIGN_SYSTEM.md](docs/DESIGN_SYSTEM.md)
