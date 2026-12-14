# Règles métier

Ce document consigne les règles **validées**. Une règle non validée est
marquée « à valider » et ne doit pas être implémentée comme définitive.

## Montants et devises (principes techniques actés)

- Montants stockés en entiers (`bigint`) dans l'unité mineure de la devise,
  accompagnés du code ISO 4217. Aucun flottant binaire.
- XOF (franc CFA BCEAO) : 0 décimale ; EUR : 2 décimales. Les exposants
  proviennent d'une table de référence unique.
- Règles d'arrondi centralisées dans un composant unique (mode d'arrondi par
  devise et par usage : à valider métier).
- Plusieurs devises possibles par organisation ; conversion : à valider.

## Encaissements (principes actés, détail à valider)

- Moyens : espèces, carte, Mobile Money, paiements mixtes.
- Chaque encaissement porte une clé d'idempotence ; une même clé ne produit
  jamais deux encaissements.
- Opérations validées immuables ; annulation et remboursement par opérations
  correctives liées et tracées (auteur, motif, horodatage).
- Écritures financières dans des transactions SQL.

## Temps

- Horodatages stockés en UTC ; affichage dans le fuseau de l'établissement.
- Journée d'exploitation / clôture pouvant dépasser minuit : à valider.

## Fiscalité et comptabilité

- Taxes paramétrables par établissement ; **aucun taux n'est codé en dur**.
- Exports comptables adaptables au SYSCOHADA : plan de comptes et schémas
  d'écritures à fournir/valider par un expert-comptable.
- Le logiciel n'est **ni conforme ni certifié** à ce jour ; aucune mention
  contraire ne doit apparaître sans validation réglementaire documentée.
