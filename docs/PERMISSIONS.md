# Rôles et permissions

Source de vérité : `app/Domain/Identity/Enums/Permission.php` et
`app/Domain/Identity/Enums/RoleKey.php`, synchronisés en base par la migration
`2026_12_15_100300_seed_roles_and_permissions` (`SyncAccessControl`).
Toute modification de la matrice passe par une nouvelle migration appelant
`SyncAccessControl`. La matrice est aussi consultable dans l'application
(Administration > Rôles et permissions).

## Principes

- **Contexte** : chaque permission est évaluée dans l'organisation active
  (`TenantContext`), jamais globalement. Les capacités `Gate` portent le nom
  de la permission (`Gate::authorize('employee.invite')`).
- **Portée** : rôles « organisation » (propriétaire, administrateur, comptable)
  = tous les établissements ; rôles « établissement » = uniquement les
  établissements affectés (`establishment_assignments`), sauf option « tous
  les établissements » accordée par un acteur qui couvre lui-même toute
  l'organisation.
- **Délégation (moindre privilège)** : on n'attribue qu'un rôle de rang
  strictement inférieur au sien (le propriétaire peut nommer un autre
  propriétaire) ; un responsable d'établissement ne délègue que des rôles
  d'établissement, sur ses propres établissements ; personne ne modifie son
  propre rôle ni ne se désactive ; le dernier propriétaire actif ne peut être
  ni rétrogradé ni désactivé (`App\Domain\Identity\AccessRules`).
- **Super administrateur** : relève de la plateforme (`users.is_platform_admin`),
  sans accès par défaut aux données des organisations. Aucune interface de
  plateforme en phase 1.
- Les permissions des modules futurs (catalogue, commandes, caisse…) sont
  déclarées mais n'ouvrent aucune fonctionnalité tant que le module n'existe pas.

## Rangs

| Rôle | Clé | Portée | Rang |
| --- | --- | --- | --- |
| Propriétaire | `owner` | Organisation | 100 |
| Administrateur d'organisation | `org_admin` | Organisation | 90 |
| Responsable d'établissement | `manager` | Établissements | 70 |
| Comptable | `accountant` | Organisation | 60 |
| Gestionnaire de stock | `stock_keeper` | Établissements | 40 |
| Caissier | `cashier` | Établissements | 30 |
| Serveur | `waiter` | Établissements | 20 |
| Cuisinier | `cook` | Établissements | 20 |
| Livreur | `courier` | Établissements | 10 |

## Matrice

| Permission | Propriétaire | Administrateur d'organisation | Responsable d'établissement | Comptable | Caissier | Serveur | Cuisinier | Gestionnaire de stock | Livreur |
| --- | :-: | :-: | :-: | :-: | :-: | :-: | :-: | :-: | :-: |
| `organization.view` | X | X | X | X | | | | | |
| `organization.update` | X | X | | | | | | | |
| `organization.archive` | X | | | | | | | | |
| `establishment.view` | X | X | X | X | X | X | X | X | X |
| `establishment.create` | X | X | | | | | | | |
| `establishment.update` | X | X | X | | | | | | |
| `establishment.archive` | X | X | X | | | | | | |
| `employee.view` | X | X | X | | | | | | |
| `employee.invite` | X | X | X | | | | | | |
| `employee.update` | X | X | X | | | | | | |
| `employee.deactivate` | X | X | X | | | | | | |
| `role.view` | X | X | X | | | | | | |
| `role.assign` | X | X | X | | | | | | |
| `audit.view` | X | X | | | | | | | |
| `catalog.manage` | X | X | X | | | | | X | |
| `order.create` | X | X | X | | X | X | | | |
| `order.cancel` | X | X | X | | | | | | |
| `payment.create` | X | X | X | | X | | | | |
| `payment.refund` | X | X | X | | | | | | |
| `cash.open` | X | X | X | | X | | | | |
| `cash.close` | X | X | X | | X | | | | |
| `kitchen.view` | X | X | X | | | | X | | |
| `inventory.manage` | X | X | X | | | | | X | |
| `delivery.handle` | X | X | | | | | | | X |
| `report.view` | X | X | X | X | | | | | |
| `accounting.export` | X | X | | X | | | | | |
