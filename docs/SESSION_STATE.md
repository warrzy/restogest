# État de session (reprise automatique)

> À lire au démarrage de chaque session, juste après CLAUDE.md. Mis à jour à chaque lot.

- **Mis à jour** : 2026-12-16 (Europe/Paris)
- **Branche** : `main`, suivie de `origin/main`, tout est poussé
- **Dernier commit de code vérifié par la CI** : `a006ca5` — CI entièrement verte
  (https://github.com/warrzy/restogest/actions/runs/49570683829)
- **Phase 0** : validée (`d3231e4`). **Phase 1** : validée (commit
  `feat: phase 1 validée`, documentation seule par-dessus `a006ca5`)
- **2026-12-16** : supervision planifiée abandonnée (tâche désactivée, plus de
  verrous). Lot P2-1 : renommage NABA RESTO + refonte + page d'accueil.
- P1 préparé : `deploy-preprod.yml` + `scripts/deploy-preprod.sh` (flock),
  en attente des secrets et du DNS (KI-010, `docs/DEPLOYMENT.md`).
- Dépendances : Symfony 7.4.27 (KI-011) via `composer-update.yml`.
- **P3 livré** (super administration, voir `docs/P3_SPEC.md`). Premier
  administrateur : `php artisan naba:platform-admin`. En démonstration, le
  compte `plateforme@restogest.test` active sa 2FA à la première connexion.
- **P4-1 livré** (catalogue : `/app/catalogue`, voir `docs/P4_SPEC.md`).
- **Ensuite** : P4-2 (formules, prix par établissement, photos), puis la
  préparation de P5.

## Environnement local de l'agent

Packagist reste inaccessible, mais `composer install` fonctionne grâce au lock
versionné et à `scripts/seed-composer-cache.sh` (archives reconstituées depuis
les dépôts Git officiels). Services : `make up LOCAL=1`. Navigateur : Chrome
système détecté automatiquement. Pint autonome : `php /opt/tools/pint/builds/pint`
(ou `vendor/bin/pint`).

Si l'environnement a été réinitialisé :
```bash
make up LOCAL=1
./scripts/seed-composer-cache.sh && composer install --prefer-dist
npm ci && cp -n .env.example .env && php artisan key:generate && php artisan migrate
make report
```

## Tests (2026-12-15)

| Vérification | Local | CI (`a006ca5`) |
| --- | --- | --- |
| Pest | 82/82 (714 assertions) | 82/82 |
| dont isolation multi-tenant | 14/14 | 14/14 |
| Larastan niveau 8 | 0 erreur | 0 erreur |
| Pint | OK | OK |
| Migrations fresh → reset → migrate | OK | OK |
| ESLint, Prettier, vue-tsc | OK | OK |
| Vitest | 11/11 | 11/11 |
| Build de production | OK | OK |
| Playwright (ordinateur, tablette, mobile) | 23/23 | 23/23 |
| Audit Composer | non exécuté (réseau) | 0 vulnérabilité |
| Audit npm (production) | 0 | 0 |

Échoués : aucun. Non exécutés : audit Composer en local (restriction réseau,
couvert par la CI) ; installation VPS complète ; conteneurs Docker.

## Erreurs corrigées pendant la phase 1 (pour mémoire)

| Erreur | Catégorie | Correction |
| --- | --- | --- |
| ULID publics vides (`parent::` dans un trait) | Développement | Surcharge supprimée (Laravel génère déjà en minuscules) |
| POST d'étape d'onboarding sans brouillon → 404 | Développement | Création du brouillon centralisée |
| Acceptation d'une invitation d'une autre organisation → 404 (liaison restreinte) | Développement | Paramètre de route distinct, contrôle par e-mail vérifié |
| Étape 3 non pré-remplie (composant réutilisé) | Développement | Réinitialisation des formulaires à chaque étape |
| `mkdir(): File exists` sur envois d'e-mails simultanés | Développement | Création de dossier tolérante à la concurrence |
| Débordement horizontal du profil sur mobile | Développement | Champ fichier flexible |
| Playwright bloqué à l'arrêt (`artisan serve`) | Infrastructure | Serveur PHP intégré direct (ADR-023) |
| Sélecteurs de test sur libellés avec astérisque | Développement (tests) | Ciblage par identifiant |

## Prochaine commande pertinente

```bash
git pull --ff-only && make doctor && make report
```

## Prochaine action de développement

Phase 2 (Restaurants + Catalog) selon `docs/ROADMAP.md`, après accord de
l'utilisateur. Décisions métier utiles d'ici là : pays et devises de
lancement, taxes par pays, politique de double authentification (voir
`docs/PHASE1_SPEC.md`, « Points à valider »).
