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
