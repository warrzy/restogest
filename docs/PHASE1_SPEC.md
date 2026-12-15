# Spécification — Phase 1 : Identity et Tenancy

Statut : **implémentée (2026-12-15)** — voir PROGRESS.md. Les rôles retenus
sont décrits dans PERMISSIONS.md ; un utilisateur peut appartenir à plusieurs
organisations. Les points « à valider » ci-dessous restent des décisions métier.

## Objectif

Permettre à une organisation (tenant) de créer un compte, d'y rattacher des
établissements et des utilisateurs avec des rôles, avec une isolation stricte
des données entre organisations et, selon les permissions, entre établissements.

## Périmètre

1. Authentification : inscription d'une organisation + premier administrateur,
   connexion, déconnexion, réinitialisation du mot de passe, vérification de
   l'e-mail. Laravel Fortify (paquet officiel) côté serveur, pages Inertia.
   Connexion par code PIN de caisse : phase 3.
2. Organisations : création, paramètres de base (nom, pays, devise par défaut,
   fuseau horaire par défaut).
3. Établissements : création/modification/archivage par un administrateur.
4. Membres : invitation par e-mail, rôle par organisation, accès limité à
   certains établissements.
5. Contexte tenant : organisation et établissement courants résolus côté
   serveur ; sélecteur d'établissement dans la barre supérieure.
6. Journal d'audit minimal : connexions, changements de rôle, création
   d'établissement.

## Rôles initiaux (à valider)

| Rôle | Portée | Droits principaux |
| --- | --- | --- |
| Propriétaire | Organisation | Tout, y compris abonnement et suppression |
| Administrateur | Organisation | Établissements, membres, paramètres |
| Gérant | Établissements assignés | Exploitation, rapports de ses établissements |
| Caissier | Établissements assignés | Caisse uniquement (phase 3) |
| Serveur | Établissements assignés | Prise de commande (phase 3) |
| Cuisine | Établissements assignés | Écran cuisine (phase 4) |

Implémentation : permissions déclarées en code (enum), rôles = ensembles de
permissions ; Policies Laravel. Un paquet tiers (ex. spatie/laravel-permission)
sera évalué contre une implémentation maison simple.

## Critères d'acceptation

- Un utilisateur ne voit jamais les données d'une autre organisation
  (tests Feature pour chaque route, y compris avec identifiants falsifiés).
- Un gérant ne voit que les établissements qui lui sont assignés.
- L'organisation/établissement envoyé par le client est toujours revérifié.
- Parcours inscription → connexion → création d'établissement → invitation
  validé par Playwright sur desktop, tablette, mobile.
- `make report` sans échec ni vérification non exécutée.

## Modèle de données

Voir `docs/DATABASE.md`, section « Modèle multi-tenant ».

## Points à valider (métier)

- Un utilisateur peut-il appartenir à plusieurs organisations ? (proposé : oui)
- Pays et devises du lancement ; langues autres que le français.
- Politique de mot de passe et double authentification obligatoire pour les propriétaires.
