# Architecture

## Vue d'ensemble

Monolithe modulaire Laravel servant une interface Vue 3 via Inertia.js
(pas d'API publique séparée à ce stade). PostgreSQL unique partagé entre
tenants, Redis pour cache, sessions et files d'attente.

```
Navigateur (Vue 3 + TS, Inertia)  ──HTTP──▶  Laravel (routes web, contrôleurs minces)
                                                │
                                                ├─ app/Domain/<Module>   logique métier
                                                ├─ app/Support           code technique transverse
                                                ├─ PostgreSQL            données (multi-tenant partagé)
                                                └─ Redis                 cache, sessions, files
```

## Arborescence

| Chemin | Rôle |
| --- | --- |
| `app/Http/Controllers` | Contrôleurs minces (orchestration, réponse Inertia/JSON) |
| `app/Http/Requests` | Validation (FormRequest) — à partir de la phase 1 |
| `app/Http/Middleware` | `HandleInertiaRequests` (props partagées) |
| `app/Domain/<Module>` | Modules métier (Actions, Models, Policies, Events, Jobs, Data) |
| `app/Support` | Technique transverse (ex. `Support/Health/SystemHealth`) |
| `resources/js/pages` | Pages Inertia (`app/…` = espace de gestion) |
| `resources/js/layouts` | Gabarits (`AppLayout` : navigation latérale + barre supérieure) |
| `resources/js/components` | Composants applicatifs ; `ui/` = shadcn-vue |
| `resources/js/config` | Configuration frontend (navigation) |
| `resources/css/app.css` | Jetons du système de design |
| `tests/` | Pest (Feature, Unit, Arch) et Playwright (`e2e/`) |

## Domaines implémentés (phase 1)

| Dossier | Contenu |
| --- | --- |
| `app/Domain/Identity` | Énumérations `Permission`/`RoleKey`, modèles `Role`, `Membership`, `Invitation`, règles de délégation `AccessRules`, actions `InviteCollaborator`, `AcceptInvitation`, `SyncAccessControl`, notifications françaises |
| `app/Domain/Tenancy` | `Organization`, `Establishment`, `OpeningHour`, `ClosureDay`, `TenantContext` (contexte par requête), action `CreateOrganization` |
| `app/Domain/Onboarding` | Brouillon de parcours (`OnboardingDraft`), règles de validation partagées |
| `app/Domain/Audit` | Journal `AuditLog` (insertion seule), action `RecordAudit` |
| `app/Http/Controllers/Auth` | Inscription, connexion, réinitialisation, vérification d'e-mail (Laravel natif) |
| `app/Http/Controllers/App` | Espace de gestion : contexte, profil, organisation, établissements, collaborateurs, rôles |
| `app/Support` | Santé, médias privés, boîte aux lettres de développement, données de référence |

Le domaine « Restaurants » de la cartographie est porté par `Tenancy`
(`Establishment`) : un établissement est l'unité d'isolation secondaire.

### Résolution du contexte tenant

1. `EnsureUserIsActive` (groupe web) : compte désactivé → déconnexion immédiate.
2. `ResolveTenantContext` (alias `tenant`, priorité **avant** `SubstituteBindings`) :
   appartenances actives de l'utilisateur (organisations non archivées) →
   organisation de la session, sinon `users.current_organization_id`, sinon la
   première ; établissement actif accessible de la session ou du compte, sinon
   le premier. Aucune appartenance → onboarding.
3. Liaisons de route `{establishment}`, `{membership}`, `{invitation}`
   restreintes au contexte (`AppServiceProvider`) : un identifiant étranger
   donne une 404.
4. Chaque contrôleur appelle `Gate::authorize('<permission>')` ; les règles de
   délégation passent par `AccessRules`.
5. `HandleInertiaRequests` ne partage que l'utilisateur, l'organisation active
   et ses établissements accessibles.

## Domaines fonctionnels (cartographie)

Chaque domaine deviendra `app/Domain/<Nom>` lorsqu'une phase l'implémente.

| Domaine | Responsabilité | Dépend de |
| --- | --- | --- |
| Identity | Utilisateurs, authentification, rôles et permissions | — |
| Tenancy | Organisations (tenants), résolution du contexte, isolation | Identity |
| Restaurants | Établissements, paramètres (devise, fuseau, taxes) | Tenancy |
| Catalog | Cartes, catégories, produits, variantes, menus QR | Restaurants |
| Sales | Commandes, tickets, lignes, remises, annulations | Catalog |
| Payments | Encaissements (espèces, carte, Mobile Money, mixtes), remboursements, idempotence | Sales |
| CashRegister | Caisses, sessions, fonds, clôtures | Payments |
| Dining | Salles, tables, plans | Restaurants |
| Kitchen | Bons et écrans cuisine | Sales |
| Inventory | Stocks, mouvements, inventaires | Catalog |
| Purchasing | Fournisseurs, commandes d'achat, réceptions | Inventory |
| Customers | Fiches clients, fidélité | Tenancy |
| Reservations | Réservations de tables | Dining, Customers |
| Accounting | Journaux, exports comptables (adaptable SYSCOHADA) | Payments |
| Reporting | Tableaux de bord, rapports | tous (lecture) |
| Subscriptions | Abonnements SaaS des organisations | Tenancy |
| Notifications | E-mail, SMS, notifications internes | — |
| Audit | Journal d'audit immuable des opérations sensibles | tous |

Règle de dépendance : un module n'accède aux données d'un autre que via ses
Actions/Services publics ou ses événements, jamais par ses tables directement
(contrôle progressif par tests d'architecture Pest).

## Multi-tenant

- PostgreSQL partagé ; colonne `organization_id` (et `establishment_id` si
  pertinent) sur toute table métier, indexée, avec clé étrangère.
- Le tenant courant est résolu côté serveur (utilisateur authentifié →
  appartenance → organisation/établissement autorisés), jamais depuis une
  valeur transmise par le client sans vérification.
- Isolation appliquée par scope global Eloquent **et** par Policies ; tests
  d'isolation systématiques (un utilisateur de A ne voit/modifie rien de B).
- Option future à évaluer : Row Level Security PostgreSQL en défense en profondeur.

## Hors ligne (futur)

La caisse devra fonctionner hors ligne : identifiants générés côté client
(UUID v7), file locale d'opérations, synchronisation idempotente. Conception
détaillée à produire avant le module Sales.
