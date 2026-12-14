# Base de données

## Moteurs

- PostgreSQL 16 (développement local, Docker et CI).
- Redis 7 : cache (`CACHE_STORE=redis`), sessions, files (`QUEUE_CONNECTION=redis`).

## Bases

| Base | Usage | Réinitialisable |
| --- | --- | --- |
| `restogest` | Développement | Non (données de travail) |
| `restogest_test` | Tests Pest, vérification des migrations | Oui, automatiquement |
| `restogest_e2e_test` | Tests Playwright en CI | Oui |

Création locale idempotente : `./scripts/db-setup.sh` (appelé par `make up LOCAL=1`).
Docker : `docker/postgres/init-test-db.sql` crée `restogest_test`.
Garde-fou : `tests/TestCase.php` et `scripts/check-migrations.sh` refusent toute
base dont le nom ne se termine pas par `_test`.

Redis en test : bases logiques 14 (défaut) et 15 (cache), séparées du développement.

## Schéma actuel (phase 0)

Migrations du squelette Laravel uniquement : `users`, `password_reset_tokens`,
`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.
Elles seront revues en phase 1 (Identity/Tenancy).

## Conventions (à appliquer dès la phase 1)

- Clés primaires : `bigint` identity ; identifiants exposés : UUID v7 (`uuid`)
  pour les ressources synchronisables hors ligne.
- Tables métier : `organization_id` non nul, indexé, clé étrangère ;
  `establishment_id` lorsque la donnée est propre à un établissement.
- Montants : `bigint` (unité mineure) + `currency char(3)`.
- Horodatages `timestamptz` (UTC).
- Opérations financières validées : jamais d'`UPDATE`/`DELETE` ; corrections
  par nouvelles lignes liées.
- Toute migration doit être réversible (`down`) ; vérification :
  `make check-migrations` (fresh → reset → migrate).

## Modèle multi-tenant (proposition pour la phase 1, non implémenté)

```
organizations ──< establishments
      │                 │
      └──< memberships >──┐        users (globaux, sans organization_id)
              │           │
              └──< membership_establishment (accès restreint par établissement)
```

| Table | Colonnes clés | Remarques |
| --- | --- | --- |
| `organizations` | `id`, `uuid`, `name`, `country_code char(2)`, `default_currency char(3)`, `default_timezone`, `created_at` | Le tenant |
| `establishments` | `id`, `uuid`, `organization_id` FK, `name`, `currency char(3)`, `timezone`, `archived_at` | Unicité (`organization_id`, `name`) |
| `users` | `id`, `uuid`, `name`, `email` unique, `password` | Un utilisateur peut appartenir à plusieurs organisations (à valider) |
| `memberships` | `id`, `organization_id` FK, `user_id` FK, `role`, `all_establishments bool` | Unicité (`organization_id`, `user_id`) |
| `membership_establishment` | `membership_id` FK, `establishment_id` FK | Établissements autorisés si `all_establishments = false` ; contrainte : même organisation |
| `audit_logs` | `id`, `organization_id`, `establishment_id` null, `user_id` null, `action`, `subject_type`, `subject_id`, `context jsonb`, `ip`, `created_at` | Insertion seule |

Règles :

- Toute future table métier : `organization_id` non nul + index composite
  commençant par `organization_id` ; `establishment_id` lorsque pertinent, avec
  clé étrangère composite (`organization_id`, `establishment_id`) vers
  `establishments (organization_id, id)` pour empêcher tout rattachement croisé.
- Modèles tenant-scoped : trait `BelongsToOrganization` (scope global +
  renseignement automatique depuis le contexte serveur), jamais depuis la requête.
- Défense en profondeur envisagée : Row Level Security PostgreSQL avec
  `SET LOCAL app.organization_id` par transaction (décision en phase 1).
