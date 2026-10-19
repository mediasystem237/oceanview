# Déploiement — Ocean View Kribi

Checklist de mise en production. Chaque case doit être cochée avant d'ouvrir le site au public.

## 1. Serveur

- [ ] PHP **8.3+** avec les extensions : `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `bcmath`, `intl`, **`zip`**, **`gd`** (exports Excel / PDF).
- [ ] MySQL / MariaDB, base et utilisateur dédiés.
- [ ] Node.js (uniquement pour compiler les assets, peut se faire en local).
- [ ] Domaine pointé + **certificat HTTPS** (Let's Encrypt).
- [ ] Racine web du vhost = dossier **`public/`** (jamais la racine du projet).

## 2. Configuration

- [ ] Copier `.env.production.example` en `.env` et remplir **toutes** les valeurs `<...>`.
- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `APP_URL=https://…`.
- [ ] `php artisan key:generate`
- [ ] SMTP configuré et testé (voir §5).

## 3. Installation

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # ou build local puis envoi de public/build
php artisan migrate --force
php artisan db:seed --force      # crée le compte gérant + les paramètres — JAMAIS DemoSeeder
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

- [ ] Droits d'écriture du serveur web sur `storage/` et `bootstrap/cache/`.

## 4. Tâches planifiées

- [ ] Cron (purge des demandes non abouties de plus de 12 mois, annoncée dans la politique de confidentialité) :

```
* * * * * cd /chemin/vers/ocean-view && php artisan schedule:run >> /dev/null 2>&1
```

## 5. Vérifications après mise en ligne

- [ ] `https://<domaine>/up` répond 200.
- [ ] Connexion gérant sur `/login`, puis **changer le mot de passe** dans « Mon profil ».
- [ ] Admin › Paramètres : vrais WhatsApp, téléphone, emails, adresse, conditions d'annulation, règlement intérieur, images de bannière.
- [ ] Admin › Hébergements : créer les vrais appartements et chambres (photos, tarifs, équipements).
- [ ] Envoyer une vraie demande depuis le site → l'email arrive chez le gérant ; la confirmer → l'email arrive chez le client.
- [ ] Inviter un membre du staff → l'email d'invitation arrive.
- [ ] « Mot de passe oublié » → l'email arrive.
- [ ] Télécharger un reçu PDF et un rapport Excel.
- [ ] `https://<domaine>/robots.txt` affiche le sitemap en URL complète ; soumettre `https://<domaine>/sitemap.xml` dans Google Search Console.
- [ ] Compléter les mentions légales (`LEGAL_*` dans `.env`) avec les informations du propriétaire.

## 6. Sauvegardes (obligatoire — données financières et pièces d'identité)

- [ ] Sauvegarde **quotidienne** de la base (`mysqldump`) conservée hors du serveur.
- [ ] Sauvegarde de `storage/app/public` (photos des hébergements et de la bannière).
- [ ] Restauration testée au moins une fois.

## 7. Mises à jour

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```
