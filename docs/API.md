# API et interopérabilité (architecture API-first)

Statut : conventions arrêtées le 2026-12-16 (P3). Les points d'entrée métier
seront publiés module par module ; seul `/health` est exposé aujourd'hui.
Spécification : `docs/openapi.yaml` (OpenAPI 3.1, v0).

## Principes

- **Logique métier indépendante de l'interface.** Les règles vivent dans des
  Actions et Services de domaine (`app/Domain/**`). Les contrôleurs Inertia
  (web) et les futurs contrôleurs JSON (`/api/v1`) les appellent tous les deux.
  Exemples : `SubscriptionManager`, `QuotaGuard`, `IntegrationManager`.
- **Versionnement.** Préfixe `/api/v1`. Une rupture de compatibilité donne lieu
  à une nouvelle version majeure. Les champs obsolètes restent présents au
  moins six mois.
- **Authentification.** Jetons personnels ou OAuth 2.1 (client credentials pour
  les intégrations serveur à serveur), portés par une organisation et des
  permissions explicites. Le contexte tenant est toujours déduit du jeton,
  jamais d'un paramètre client.
- **Identifiants publics.** ULID (colonne `ulid`), jamais la clé primaire.
- **Montants.** Entiers en unités mineures, accompagnés du code devise
  ISO 4217 (ex. `{"amount_minor": 15000, "currency": "XOF"}`).
- **Erreurs.** Format RFC 9457 (`application/problem+json`), libellés en
  français, code d'erreur stable dans `type`. Les quotas dépassés renvoient
  422 avec `type: quota-exceeded`.
- **Idempotence.** L'en-tête `Idempotency-Key` est obligatoire sur les POST
  qui créent des opérations financières ou des synchronisations. La réponse
  est conservée 24 h, et une même clé avec un autre corps renvoie 409.
- **Pagination.** Par curseur (`cursor`, `limit` ≤ 100).
- **Limites de débit.** Par jeton, avec les en-têtes `RateLimit-*`.

## Webhooks sortants

- Abonnement par organisation et par événement (`order.paid`,
  `subscription.updated`…).
- Signature `X-Naba-Signature: t=<timestamp>,v1=<hmac_sha256(secret, t + "." + body)>`.
  Le destinataire refuse les messages dont l'horodatage dépasse 5 minutes.
- Livraison au moins une fois, avec `X-Naba-Delivery` (ULID) pour
  dédupliquer. Relances exponentielles pendant 24 h, puis désactivation et
  alerte.

## SSO (prévu)

OpenID Connect pour l'écosystème ECOM TOUCH (KORI CAISSE, NABA TRANS,
WAGESSE) : NABA RESTO joue le rôle de client OIDC. La liaison d'un compte se
fait par adresse e-mail vérifiée et confirmation explicite.

## Synchronisation et hors ligne

- Les clients mobiles et PWA disposent d'une file locale d'opérations. Chaque
  opération porte un ULID généré côté client, qui sert de clé d'idempotence.
- Le serveur fait foi pour les opérations validées : une correction passe par
  une écriture inverse, jamais par une modification silencieuse.
- `GET /api/v1/sync?since=<curseur>` renvoie les changements par ressource.

## Connecteurs

Le catalogue est défini dans `config/integrations.php`. L'activation se fait
par organisation, selon l'offre (`IntegrationManager`). La configuration est
chiffrée, et l'historique se trouve dans `integration_sync_logs`. Aucune
connexion réelle n'est établie avant la mise en service de chaque liaison.
