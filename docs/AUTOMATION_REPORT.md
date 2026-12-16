# Rapport de supervision

Le rapport le plus récent est en haut. Une entrée n'est ajoutée qu'en cas
d'événement significatif.

## 2026-12-16 12:40 (Europe/Paris) — première exécution

| Élément | État |
| --- | --- |
| Dernier commit `main` | `ccbeb2c` (2026-12-15 16:06), documentation ; code `a006ca5` |
| Branches distantes | `main`, `automation/composer-lock` (historique, inactive) |
| Pull requests ouvertes | 0 |
| CI | Dernière exécution `49570683829` sur `a006ca5` : succès (Pest 82/82, Playwright 23/23, Larastan 0 erreur, audits 0 vulnérabilité) |
| Dernière version déployée | aucune |
| Préproduction `preprod.restogestpro.com` | Non joignable : le nom ne se résout pas depuis l'environnement de l'agent et la récupération web échoue (site inexistant ou injoignable) |
| VPS 147.79.118.212 | Non contrôlé : aucun accès autorisé (pas d'identifiants, hôte non autorisé par le réseau de l'agent) |
| Tâches planifiées existantes | aucune |

**Tâches terminées** : phases 0 et 1.
**Tâches en cours / interrompues** : aucune.
**Corrections réalisées** : aucune (aucune anomalie détectée).
**Tests** : non relancés (aucune modification de code ; dernière CI verte).

**Blocages** (intervention utilisateur nécessaire) :

1. Accès au VPS de préproduction et enregistrement DNS de `preprod.restogestpro.com`.
2. Validation des priorités P2 à P9 de la mission, absentes de la feuille de route du dépôt.
3. Nom du produit (« RestoGest » ou « NABA RESTO »).

**Prochaine action** : supervision en lecture seule de la CI (T-001) jusqu'à
levée des blocages.
