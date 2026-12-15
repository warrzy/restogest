# Feuille de route

| Phase | Contenu | Statut |
| --- | --- | --- |
| 0 | Socle technique : Laravel, Vue/Inertia/TS, Tailwind/shadcn-vue, PostgreSQL, Redis, qualité, tests, CI, Docker, design system, accueil et navigation | Validée (2026-12-15) |
| 1 | Identity + Tenancy : authentification, organisations, établissements, rôles/permissions, contexte tenant, tests d'isolation, journal d'audit minimal | Livrée (voir PROGRESS.md) |
| 2 | Restaurants + Catalog : paramètres d'établissement (devise, fuseau, taxes paramétrables), cartes, produits, menu QR public | À faire |
| 3 | Sales + Payments + CashRegister : caisse tactile, commandes, encaissements multi-moyens et mixtes, idempotence, annulations/remboursements, clôtures | À faire |
| 4 | Dining + Kitchen : plan de salle, tables, écrans cuisine | À faire |
| 5 | Inventory + Purchasing | À faire |
| 6 | Customers + Reservations | À faire |
| 7 | Reporting + Accounting (exports ; adaptation SYSCOHADA après validation métier) | À faire |
| 8 | Subscriptions + Notifications | À faire |
| 9 | Hors ligne et synchronisation de la caisse | À faire |
| 10 | Préparation production : image FPM, observabilité, sauvegardes, sécurité | À faire |

Décisions métier attendues avant les phases 3 et 7 : liste des pays cibles,
règles de TVA/taxes par pays, exigences de facturation et d'archivage,
opérateurs Mobile Money à intégrer.
