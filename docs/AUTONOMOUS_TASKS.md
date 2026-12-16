# Tâches autonomes et verrous

Document de coordination entre l'agent principal (conversation de
développement) et l'automatisation de supervision planifiée. À lire avant
toute modification du dépôt ou du VPS.

## Règles de coordination

1. **Activité de l'agent principal** : l'agent principal tient à jour la
   ligne « Agent principal » ci-dessous (`actif jusqu'à <date ISO>` quand il
   travaille, `inactif` quand il s'arrête). Une absence de commit n'est jamais
   une preuve d'arrêt.
2. **Verrous** : une tâche ou un déploiement n'est entrepris qu'après
   acquisition d'un verrou dans le tableau « Verrous ». Acquisition = commit
   modifiant uniquement ce tableau, poussé sur `main` **en avance rapide** :
   si le push est refusé (quelqu'un a poussé entre-temps), relire le fichier
   et recommencer la vérification. Un verrou expiré (date dépassée) peut être
   repris en le signalant dans le rapport.
3. **Libération** : supprimer la ligne du verrou dans le commit final de la
   tâche (ou dans un commit dédié).
4. **Sans verrou ni tâche « disponible » pour l'automatisation**, celle-ci
   reste en lecture seule (supervision, diagnostics, rapport).
5. Jamais de force push, de suppression de branche, de commit vide, ni de
   relance de CI sans modification pertinente.

## État

| Élément | Valeur |
| --- | --- |
| Agent principal | inactif (dernier lot terminé le 2026-12-15, phase 1 validée) |
| Dernière version validée | `a006ca5` (code) / `ccbeb2c` (documentation) — CI verte |
| Dernière version déployée en préproduction | aucune (aucun déploiement n'a jamais eu lieu) |
| Déploiement en cours | non |

## Verrous

| Tâche | Détenteur | Acquis le | Expire le |
| --- | --- | --- | --- |
| — | — | — | — |

## Tâches

Statuts : `disponible` (l'automatisation peut la prendre), `réservée`
(agent principal uniquement), `bloquée` (prérequis manquant), `terminée`.

| ID | Priorité | Tâche | Statut | Prérequis / remarque |
| --- | --- | --- | --- | --- |
| T-001 | P0 | Surveiller la CI de `main` et corriger les échecs (branche dédiée + pull request) | disponible | Lecture des journaux possible via `scripts/ci-status.sh` |
| T-002 | P1 | Préproduction sur le VPS 147.79.118.212 (`preprod.restogestpro.com`) | bloquée | Aucun accès autorisé au VPS ; domaine non résolu au 2026-12-16 ; scripts prêts (`scripts/install-dev.sh`, `docs/VPS_SETUP.md`) mais conçus pour un environnement de développement, pas pour la préproduction |
| T-003 | P2 | Refonte graphique et landing page | disponible | Validée par l'utilisateur le 2026-12-16 (feuille de route P0-P9) ; à réaliser après T-007 |
| T-007 | P2 | Renommer le produit en NABA RESTO (interface, titres, e-mails, documentation, `APP_NAME`) sans changer le dépôt ni les identifiants techniques | disponible | Décision utilisateur du 2026-12-16 ; branche dédiée + pull request |
| T-004 | P3 | Super administration et CMS | disponible | Validée le 2026-12-16 ; spécification à rédiger avant développement (KI-008) |
| T-005 | P4 | Catalogue, SMTP (Hostinger) et paramètres | bloquée | Phase 2 non commencée ; décisions métier attendues (docs/PHASE1_SPEC.md) ; identifiants SMTP non fournis |
| T-006 | P5-P9 | Caisse/KORI, tables, cuisine, stocks, réservations, menu QR, PWA, intégrations | bloquée | Phases ultérieures ; spécifications KORI CAISSE, NABA TRANS, WAGESSE non fournies |
