# P4 — Paramètres restaurant, catalogue, prix et fiscalité configurable

Statut : spécification du 2026-12-16. Le lot P4-1 est implémenté ; les lots
suivants sont détaillés plus bas.

## Principes

- Toutes les données du catalogue appartiennent à une organisation
  (`organization_id`). Le contexte est résolu côté serveur, jamais transmis par
  le client. Les tests d'isolation couvrent chaque ressource.
- Les montants sont stockés en entiers, en unités mineures de la devise de
  l'organisation (XOF sans décimales).
- Les taux de taxe sont exprimés en points de base (`1800` = 18,00 %),
  toujours en entiers.
- **Aucune règle fiscale n'est préremplie** : pas de taux national ni
  d'exonération supposés. Le restaurateur crée ses taux selon ses obligations.
  Le logiciel ne revendique aucune conformité.
- Le prix affiché est TTC ou HT selon `establishments.price_display`, réglage
  existant. Le calcul de taxe (arrondi centralisé) arrivera avec le module
  Ventes (P5) ; ici, seul le taux associé à chaque produit est enregistré.
- Le quota `max_products` de l'offre est appliqué côté serveur à la création
  et à l'import, sans aucune suppression en cas de réduction.

## Lot P4-1 (livré)

### Taux de taxe

Champs : nom (ex. « TVA 18 % »), taux en points de base (0 à 10 000), statut
actif, taux par défaut (un seul par organisation).

Un taux déjà utilisé par un produit ne peut pas être supprimé : il est
seulement désactivé.

### Catégories

Champs : nom, couleur parmi une palette fixe (contrastée), ordre, statut actif.

Chaque nom est unique au sein de l'organisation. Une catégorie qui contient
des produits ne peut pas être supprimée.

### Produits

- **Champs** : nom, description, catégorie, référence interne (SKU, unique
  dans l'organisation, facultative), prix de base, taux de taxe, disponibilité
  (en vente ou non), ordre.
- **Variantes** : facultatives (ex. « Petite / Grande »), chacune avec un nom
  et un prix propre. Si un produit a des variantes, son prix de base sert de
  référence et c'est la variante qui fixe le prix vendu.
- **Suppléments** : des groupes d'options (ex. « Accompagnement », minimum 0,
  maximum 2), chaque option portant un supplément de prix ≥ 0. Un groupe
  appartient à l'organisation et peut être rattaché à plusieurs produits.
- **Recherche et filtres** : par catégorie, par disponibilité et en texte
  libre.

### Import et export

- L'export CSV (séparateur `;`, UTF-8 avec BOM, compatible Excel) contient les
  colonnes suivantes :

  ```
  sku;nom;categorie;prix;taxe;disponible;description
  ```

- L'import CSV avec ces mêmes colonnes procède en plusieurs étapes :
  1. Validation ligne par ligne, avec un rapport des erreurs (numéro de ligne
     et message).
  2. Aucune écriture si une seule ligne est invalide (transaction).
  3. Création ou mise à jour par SKU.
  4. Les catégories et taxes inconnues sont refusées : on ne crée pas de taxe
     implicitement.
  5. Le quota de produits est vérifié avant écriture.

### Permissions

- `catalog.view` : consulter le catalogue. Tous les rôles l'ont, sauf le
  coursier.
- `catalog.manage` : créer, modifier, importer et exporter. Rôles :
  propriétaire, administrateur, responsable d'établissement.
- `tax.manage` : gérer les taux de taxe. Rôles : propriétaire, administrateur,
  comptable.

## Lots suivants

| Lot | Contenu |
| --- | --- |
| P4-2 | Formules (menus composés de groupes de choix), prix et disponibilité par établissement, photos de produits |
| P4-3 | Paramètres restaurant étendus (modes de service, pourboires, mentions de ticket), mise en page des tickets |
| P4-4 | Allergènes, étiquettes, duplication de produit, import de photos par lot |
