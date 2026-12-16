# Feuille de route

Fusion (2026-12-16) des phases techniques initiales et des priorités P0 à P9
de la mission de supervision. Nom commercial retenu : **NABA RESTO**
(renommage à réaliser : tâche T-007 de `docs/AUTONOMOUS_TASKS.md`).

| Priorité | Contenu | Phases d'origine | Statut |
| --- | --- | --- | --- |
| — | Socle technique (Laravel, Vue/Inertia, PostgreSQL, Redis, qualité, CI, design system) | 0 | Validé (2026-12-15) |
| — | Identité et multi-tenant (authentification, organisations, établissements, rôles, invitations, audit) | 1 | Validé (2026-12-15) |
| P0 | Stabilité, intégrité des données, non-régression (CI verte permanente, sauvegardes) | transverse | Continu |
| P1 | Préproduction sur VPS accessible en HTTPS (`preprod.restogestpro.com`) : image FPM, serveur web, sauvegardes, observabilité | 10 (avancée) | Bloqué : accès VPS et DNS |
| P2 | Refonte graphique et landing page commerciale, renommage NABA RESTO | nouveau | À faire |
| P3 | Super administration de la plateforme et CMS du site | nouveau (+ KI-008) | À faire |
| P4 | Paramètres d'établissement (devise, fuseau, taxes paramétrables), catalogue, SMTP Hostinger | 2 | À faire (décisions métier attendues) |
| P5 | Caisse tactile, commandes, encaissements multi-moyens et mixtes, idempotence, clôtures ; intégration KORI CAISSE | 3 | À faire (spécification KORI attendue) |
| P6 | Tables, plan de salle, commandes en salle, écrans cuisine | 4 | À faire |
| P7 | Stocks, achats, clients, réservations, menu QR | 5, 6, 2 | À faire |
| P8 | Applications mobiles, PWA, synchronisation hors ligne, intégrations (API OpenAPI, webhooks, SSO, NABA TRANS, WAGESSE) | 9 + nouveau | À faire |
| P9 | Rapports, comptabilité (exports, adaptation SYSCOHADA après validation), abonnements, notifications, optimisation et recette finale | 7, 8 | À faire |

## Principes d'interopérabilité (toutes priorités)

API-first avec documentation OpenAPI, isolation multi-tenant, idempotence des
opérations, webhooks signés, préparation SSO. Toute intégration simulée est
identifiée comme telle dans le code et la documentation.

## Décisions métier attendues

Pays et devises de lancement, taxes par pays, règles de facturation et
d'archivage, opérateurs Mobile Money, spécifications d'interface de KORI
CAISSE, NABA TRANS et WAGESSE, identifiants SMTP Hostinger, accès VPS.
