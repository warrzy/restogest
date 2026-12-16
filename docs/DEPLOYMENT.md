# Déploiement en préproduction

Cible : `https://preprod.restogestpro.com`, VPS Hostinger partagé
(147.79.118.212). **Jamais de production commerciale.** Les autres applications
du VPS ne sont pas modifiées : utilisateur système, pool PHP-FPM, hôte nginx,
Redis et journaux dédiés.

## Fonctionnement

1. La CI réussit sur `main` → le workflow `deploy-preprod.yml` se déclenche
   (aussi lançable à la main, avec un commit précis).
2. Groupe de concurrence GitHub `deploy-preprod` (sans annulation) : un seul
   déploiement à la fois côté GitHub.
3. Sur le VPS, `scripts/deploy-preprod.sh` :
   - prend le verrou `flock` `/var/lock/restogest-deploy.lock` ;
   - sauvegarde la base ;
   - avance en *fast-forward* uniquement vers le commit, qui doit appartenir à `origin/main` ;
   - lance `composer --no-dev`, le build front, puis `migrate --force` (jamais `fresh`) et `optimize` ;
   - recharge FPM et contrôle `/health`.
4. Si `/health` échoue et qu'aucune migration n'a été appliquée, le script
   revient automatiquement au commit précédent. Sinon, il s'arrête et indique
   la sauvegarde à utiliser.
5. Le workflow vérifie enfin `https://preprod.restogestpro.com/health`.

Historique : `/var/backups/restogest/deploy-history.log`.

Tant que les secrets ne sont pas définis, le workflow s'arrête avec une simple
notice : rien n'échoue et rien n'est déployé.

## Ce qu'il faut fournir (actions côté propriétaire)

| Élément | Où | Valeur |
| --- | --- | --- |
| DNS | Zone `restogestpro.com` | Enregistrement `A preprod → 147.79.118.212` |
| Utilisateur de déploiement | VPS | Compte `deploy` avec clé SSH dédiée ; sudo limité à `/srv/restogest/app/scripts/deploy-preprod.sh` |
| `PREPROD_SSH_HOST` | GitHub → Settings → Environments → `preprod` → Secrets | `147.79.118.212` |
| `PREPROD_SSH_USER` | idem | `deploy` |
| `PREPROD_SSH_KEY` | idem | Clé privée ed25519 dédiée (jamais réutilisée ailleurs) |
| `PREPROD_SSH_KNOWN_HOSTS` | idem | Sortie de `ssh-keyscan -t ed25519 147.79.118.212` vérifiée |

Règle sudoers (`/etc/sudoers.d/restogest-deploy`, mode 440) :

```
deploy ALL=(root) NOPASSWD: /srv/restogest/app/scripts/deploy-preprod.sh
```

## Installation initiale (une fois, sur le VPS)

```bash
git clone https://github.com/warrzy/restogest.git /tmp/restogest-install
sudo /tmp/restogest-install/scripts/install-dev.sh     # voir docs/VPS_SETUP.md
sudo apt-get install -y php8.3-fpm nginx certbot python3-certbot-nginx  # si absents
sudo cp /srv/restogest/app/deploy/php-fpm/restogest-preprod.conf /etc/php/8.3/fpm/pool.d/
sudo cp /srv/restogest/app/deploy/nginx/preprod.restogestpro.com.conf /etc/nginx/sites-available/
sudo ln -s /etc/nginx/sites-available/preprod.restogestpro.com.conf /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx php8.3-fpm
sudo certbot --nginx -d preprod.restogestpro.com
```

Dans `/srv/restogest/app/.env` (mode 600) :

- `APP_ENV=staging`, `APP_DEBUG=false` ;
- `APP_URL=https://preprod.restogestpro.com`, `SESSION_SECURE_COOKIE=true` ;
- `MAIL_MAILER=log` tant que la messagerie SMTP de bac à sable n'est pas fournie.

En préproduction (`staging`), la boîte `/_dev/mailbox` n'existe pas et le
seeder de démonstration reste autorisé : `php artisan db:seed --class=DemoSeeder`.
Ses mots de passe aléatoires sont écrits dans `storage/app/private`.

Si nginx sert déjà d'autres sites, rien d'autre n'est touché. Si le port 80
est tenu par un autre proxy (Traefik, Caddy…), adapter uniquement l'hôte
`preprod.restogestpro.com` dans ce proxy, en pointant vers le socket FPM ou un
nginx local.

## État de validation

- Syntaxe vérifiée : script (`bash -n`) et workflows (YAML).
- **Non vérifié sur le VPS** : l'agent n'a ni accès SSH ni résolution DNS de
  `preprod.restogestpro.com` (voir `KNOWN_ISSUES.md`).
