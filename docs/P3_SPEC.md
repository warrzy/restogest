# P3 — Super administration SaaS (spécification fonctionnelle et technique)

Statut : rédigée et implémentée le 2026-12-16. Directive source : « P3 — Super
administration SaaS » (ECOM TOUCH).

## 1. Accès et espaces

| Responsabilité | Espace | Condition |
| --- | --- | --- |
| Administrateur de plateforme | `/super-admin` | `users.is_platform_admin`, compte actif, e-mail vérifié, **2FA validée dans la session** |
| Membre d'une organisation (propriétaire, admin, responsable, comptable…) | `/app` | appartenance active à une organisation non archivée et non suspendue |
| Caissier, serveur, cuisinier | `/pos`, `/waiter`, `/kitchen` | **non proposés tant que les modules n'existent pas** ; ces rôles vont vers `/app` |

- Après connexion, `SpaceResolver` liste les espaces disponibles. Un seul
  espace : redirection directe. Plusieurs : page `/espaces` (choix mémorisé
  pour la session). Aucun : onboarding (organisation à créer).
- Un espace n'est proposé que si sa route existe (`Route::has`). On ne
  redirige donc jamais vers un module absent.
- Un administrateur de plateforme n'a **aucun accès implicite** aux données
  d'une organisation : `/app` ne lui est ouvert que s'il en est membre.

### Double authentification (obligatoire pour la plateforme)

- TOTP RFC 6238 (SHA-1, 6 chiffres, pas de 30 s, tolérance ±1 pas), implémenté
  dans `App\Support\Security\Totp` sans dépendance externe.
- Secret et codes de secours chiffrés (`encrypted` / `encrypted:array`).
  Huit codes de secours à usage unique, stockés hachés (SHA-256).
- Premier accès : `/super-admin/securite/2fa` impose l'activation (QR code
  généré côté navigateur depuis l'URI `otpauth://`). Ensuite chaque session
  passe par `/super-admin/2fa` ; la validation est conservée en session
  (`platform.2fa_at`). Tentatives limitées à 5 par minute.
- Dernier administrateur de plateforme actif protégé : impossible de le
  suspendre ou de lui retirer le rôle.
- Création du premier administrateur : `php artisan naba:platform-admin`
  (interactif, mot de passe saisi masqué ou généré et affiché une fois, aucun
  identifiant codé en dur, refuse en production sans `--force` confirmé).

## 2. Tableau de bord plateforme

Indicateurs calculés sur les données réelles, avec un filtre de période
(7, 30, 90 ou 365 jours) :

- organisations (actives et suspendues), établissements (sur place, à emporter…)
  et utilisateurs (actifs, suspendus, nouveaux inscrits sur la période) ;
- abonnements par statut (`trialing`, `active`, `past_due`, `suspended`,
  `canceled`, `expired`) ;
- **MRR** = somme des abonnements `active` mensuels + annuels ÷ 12, par devise
  et en unités mineures ; **ARR** = MRR × 12. Si aucun abonnement payant
  n'existe : état vide « Aucun revenu récurrent ».
- **Taux de conversion** = essais devenus `active` ÷ essais terminés sur la
  période ; « non calculable » sans essai terminé ;
- répartition géographique (pays des organisations) ;
- graphique interactif des inscriptions (utilisateurs et organisations par
  jour), survol et clavier ;
- journal des dernières activités (audit), centre de notifications (essais
  qui se terminent, abonnements impayés, e-mails en échec, organisations
  suspendues), recherche globale (organisations, utilisateurs) et actions
  rapides ;
- état technique : PostgreSQL, Redis, file d'attente (taille, jobs en échec),
  version de l'application. **Ce bloc quitte le tableau de bord restaurateur.**

## 3. Entreprises clientes

- La liste propose une recherche (nom, ville, e-mail) et des filtres (statut,
  offre, pays, statut d'abonnement). Elle est paginée, et l'export CSV se
  limite aux champs administratifs.
- La fiche comporte des onglets :
  - Vue générale ;
  - Établissements (nom, type, ville, statut) ;
  - Utilisateurs (nom, e-mail, rôle, statut) ;
  - Abonnement (actions) ;
  - Facturation (état vide : module à venir) ;
  - Modules (fonctionnalités de l'offre) ;
  - Intégrations ;
  - Historique (audit de l'organisation).
- Suspension et réactivation se font avec un motif obligatoire. Elles sont
  journalisées et un e-mail part aux propriétaires.
- Une organisation suspendue est bloquée dans `/app` (page explicative) ; ses
  données ne sont ni modifiées ni supprimées.
- **Aucune donnée opérationnelle ou financière détaillée** n'est visible
  (ventes, caisses, clients) : seules les métadonnées administratives le sont.
- **Accès support temporaire** :
  - L'administrateur demande l'accès en donnant un motif, une durée (15 à
    120 min) et éventuellement une référence de ticket.
  - L'octroi est journalisé, et les propriétaires sont notifiés par e-mail.
  - L'accès est révocable à tout moment et expire automatiquement.
  - Tant qu'il est valide, le détail est visible en lecture seule (horaires,
    affectations) ; chaque consultation est journalisée.

## 4. Utilisateurs

- Recherche par nom, e-mail ou téléphone ; la fiche montre les organisations,
  les rôles, le statut, les dates de connexion et l'historique.
- Actions disponibles, toutes journalisées :
  - suspendre ou réactiver le compte (motif obligatoire) ;
  - révoquer les sessions (`users.sessions_revoked_at` : toute session ouverte
    avant cette date est fermée par `EnsureSessionNotRevoked`, et le jeton
    « se souvenir de moi » est renouvelé) ;
  - envoyer un lien de réinitialisation du mot de passe ;
  - attribuer ou retirer le rôle d'administrateur de plateforme.
- Aucun mot de passe ni secret n'est jamais exposé.

## 5. Offres commerciales (`plans`)

Champs :

| Catégorie | Champs |
| --- | --- |
| Identité | code stable, nom, description |
| Tarifs | prix mensuel et annuel en unités mineures (`bigint`, nullable = « tarif à définir »), devise ISO 4217 |
| Conditions | durée d'essai (jours) |
| Limites | établissements, utilisateurs, caisses, produits, stockage (Mo) — `null` = illimité explicite |
| Fonctionnalités | liste issue de `PlanFeature` |
| Publication | actif, visible sur le site, ordre de présentation |
| Suivi | numéro de version |

- Quatre offres de démonstration (Découverte, Essentiel, Professionnel,
  Entreprise) sont créées **sans aucun tarif** : prix `null`, affichés « Tarif
  à définir ».
- Chaque modification incrémente la version et est journalisée (avant et après).
- **Les contrats existants ne changent pas** : un abonnement fige les
  conditions de l'offre (`subscriptions.terms`, jsonb) à sa souscription et à
  chaque changement explicite. On peut ensuite appliquer volontairement la
  nouvelle version à un abonnement (« Appliquer la version courante »),
  action journalisée.

## 6. Abonnements

- Une organisation a au plus un abonnement courant (index unique partiel sur
  les statuts non terminaux).
- Les cycles possibles sont `free`, `monthly` et `yearly`. Le prix appliqué et
  la devise sont figés dans `terms`.

Transitions (`SubscriptionManager`) :

| Action | Statut de départ | Statut d'arrivée | Effet |
| --- | --- | --- | --- |
| Attribuer | — | `trialing` (si essai) ou `active` | — |
| Renouveler | `active`, `past_due`, `expired` | `active` | Période suivante. **Aucun paiement réel :** renouvellement manuel enregistré. |
| Suspendre | `trialing`, `active`, `past_due` | `suspended` | — |
| Réactiver | `suspended` | `active` (ou `trialing` si l'essai court encore) | — |
| Résilier | tout statut non terminal | `canceled` | — |
| Changer d'offre | tout statut non terminal | inchangé | Nouvelles conditions figées, journalisées. |

`naba:subscriptions:sweep`, planifiée toutes les heures, applique les
échéances :

| Situation | Nouveau statut |
| --- | --- |
| Essai terminé | `past_due` |
| Période terminée (abonnement `active` non gratuit) | `past_due` |
| `past_due` depuis plus de la durée de grâce (7 jours par défaut, paramétrable) | `expired` |
| Essai se terminant dans 3 jours | Statut inchangé ; e-mail de rappel unique |

- Chaque changement de statut est enregistré dans `subscription_events`.
- Les quotas sont vérifiés côté serveur par `QuotaGuard` (établissements,
  utilisateurs, et plus tard caisses et produits) :
  - Ils sont lus dans les conditions figées de l'abonnement courant.
  - Sans abonnement, l'offre par défaut des paramètres s'applique ; à défaut,
    aucune limite.
  - Un dépassement renvoie une erreur de validation explicite, ou un 422 en
    JSON.
- Si un quota est réduit sous l'usage actuel, rien n'est supprimé ni
  désactivé. La création est bloquée et l'organisation est signalée « au-delà
  de son offre » dans le super admin et dans `/app`.
- Paiements : l'interface `PaymentGateway` et le registre des prestataires
  (Stripe, Orange Money, Wave, Moov Money) sont déclarés « non connectés ».
  Aucun appel réseau, aucun paiement.

## 7. Site internet (CMS)

- Le contenu est un document JSON versionné (`site_revisions`), dont le statut
  est `draft`, `published` ou `archived`.
- Il se découpe en sections :
  - identité et apparence (nom commercial, logo, favicon, couleurs principale
    et d'accent avec contrôle de contraste) ;
  - accueil (hero) ;
  - fonctionnalités ;
  - tarifs (texte uniquement) ;
  - témoignages ;
  - FAQ ;
  - contact et réseaux sociaux ;
  - pages libres ;
  - SEO ;
  - menu et pied de page ;
  - visibilité et ordre des sections.
- Cycle de vie :
  - Chaque modification enregistre le brouillon. La prévisualisation se fait
    sur `/super-admin/site/apercu` (rendu public avec le brouillon).
  - La publication archive la version publiée précédente.
  - L'historique liste toutes les versions ; la restauration copie une
    version dans un nouveau brouillon.
- **Tarifs** : la page d'accueil lit directement les offres `is_active` et
  `is_public`. Le CMS ne stocke aucun prix : il n'y a qu'une seule source.
- **Témoignages** : la liste est vide par défaut. Chaque témoignage exige
  l'attestation « témoignage réel, accord écrit du client », et rien de fictif
  n'est livré.
- Médias : téléversement d'images (PNG, JPEG, WebP, SVG refusé ; 4 Mo max) sur
  le disque public `site/`.
- Pages libres : `/pages/{slug}`, texte brut en paragraphes (aucun HTML
  injecté).

## 8. Paramètres de la plateforme (`platform_settings`)

Les paramètres sont rangés par groupe dans un jsonb, avec les secrets chiffrés :

- identité ;
- commercial (devise par défaut, délai de grâce) ;
- pays actifs, devises, langues (français actif, anglais prévu) et fuseau par
  défaut ;
- inscription (ouverte ou fermée, offre et essai par défaut) ;
- sécurité (2FA de la plateforme obligatoire, non désactivable ; longueur
  minimale des mots de passe) ;
- SMTP ;
- notifications (adresse d'alerte, choix des alertes) ;
- intégrations (activation globale par connecteur) ;
- maintenance.

Le **mode maintenance** est réversible depuis l'interface. Le site public et
`/app` affichent la page 503 avec le message choisi. Restent accessibles :
`/connexion`, `/super-admin/**` pour les administrateurs de plateforme, et
`/health`.

## 9. SMTP (Hostinger)

- Valeurs par défaut : `smtp.hostinger.com`, port 465, TLS implicite
  (`smtps`), identifiant = adresse complète.
- Le mot de passe est chiffré et n'est jamais renvoyé à l'interface (indicateur
  « défini »).
- On configure l'expéditeur, le nom, l'adresse de réponse et le mode sandbox
  (activé par défaut).
- En sandbox, aucun envoi externe : les messages passent par le transport
  `devbox` et sont listés dans l'historique.
- Hors sandbox, le mailer `platform` est construit depuis les paramètres
  (`PlatformMailConfigurator`).
- Le test de connexion ouvre puis ferme la session SMTP (délai 10 s, erreurs
  traduites) ; il est refusé en sandbox. Le test d'envoi produit un message
  simulé en sandbox.
- L'historique `mail_logs` (événements `MessageSending`, `MessageSent`, jobs
  en échec) affiche les jobs en file et en échec, avec relance.
- Notifications en file : 3 tentatives, puis attente de 1, 5 et 15 minutes.
- Modèles HTML aux couleurs de NABA RESTO :
  - bienvenue ;
  - vérification ;
  - réinitialisation ;
  - invitation ;
  - activation d'abonnement ;
  - fin d'essai proche ;
  - renouvellement ;
  - suspension ;
  - réactivation.

  Une prévisualisation est disponible pour chacun.
- Factures PDF : `InvoiceData` est préparé (montants en unités mineures). Le
  rendu PDF reste à faire, car aucune bibliothèque n'est installable sans
  Packagist.
- MailerLite reste un connecteur marketing distinct. Il n'est jamais utilisé
  pour les e-mails transactionnels.

## 10. Intégrations

- Catalogue `config/integrations.php` :
  - **Écosystème** : KORI CAISSE, NABA TRANS, WAGESSE, MailerLite.
  - **Paiements** : Stripe, Orange Money, Wave, Moov Money.
  - **Prévus** : stocks, RH, hôtellerie, comptabilité, CRM.
- Chaque connecteur a une catégorie, un état de disponibilité et la
  fonctionnalité d'offre requise.
- `organization_integrations` porte, par organisation, le statut
  (`inactive`, `pending`, `active`, `error`, `revoked`), la configuration
  chiffrée, l'auteur et les dates.
- `integration_sync_logs` conserve l'historique et les erreurs.
- L'activation n'est possible que si le connecteur est disponible, activé
  globalement et inclus dans l'offre de l'organisation. La révocation est
  journalisée.
- **Aucune connexion réelle** n'est faite : les connecteurs « disponibles »
  attendent leurs identifiants.
- API-first : la spécification `docs/openapi.yaml` (v0) décrit `/api/v1`, les
  conventions de webhooks signés (HMAC-SHA256), l'en-tête `Idempotency-Key`
  et le SSO prévu (OIDC). La logique métier reste dans des Actions
  indépendantes d'Inertia.

## 11. Identité graphique du super admin

Elle est distincte de l'espace restaurateur. La navigation est indigo nuit
(`#141B2D`) avec un liseré or, et le contenu dense. Les indicateurs
s'affichent en chiffres Bricolage, et les statuts sous forme de badges
colorés. Les tableaux sont compacts, avec en-têtes collants, et passent en
cartes sur mobile.

## 12. Tests

- Pest couvre :
  - l'accès réservé (refusé aux propriétaires et collaborateurs) et la 2FA
    (activation, challenge, codes de secours) ;
  - la suspension et la réactivation, des comptes comme des organisations ;
  - la révocation de sessions ;
  - les transitions d'abonnement, la commande d'échéances et les quotas ;
  - le versionnage des offres et le fait qu'un contrat signé ne change pas ;
  - la publication, la restauration et la répercussion du CMS sur l'accueil ;
  - la sandbox SMTP et le chiffrement des secrets ;
  - les intégrations ;
  - la commande de création d'administrateur ;
  - le mode maintenance ;
  - l'isolation multi-tenant.
- Playwright couvre le parcours super administrateur (connexion, 2FA,
  tableau de bord, entreprise, offre, publication CMS visible sur la page
  d'accueil) et le rendu mobile.
