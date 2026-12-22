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

- [ ] Cron (purge des demandes non abouties de plus de 12 mois, annoncée dans la politique de confidentialité, et du journal des connexions de plus de 180 jours) :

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
- [ ] Photos déjà en ligne avant l'optimisation automatique : `php artisan photos:optimize --dry-run`, puis sans `--dry-run`.

## 5 bis. Sécurité

- [ ] Derrière Cloudflare ou un proxy Nginx : `TRUSTED_PROXIES=*` (sinon HTTPS, HSTS et les IP du journal des connexions sont faux).
- [ ] CSP : la première semaine, `SECURITY_CSP_REPORT_ONLY=true` ; ouvrir le site et l'extranet avec la console du navigateur (F12) et vérifier qu'aucune ressource n'est signalée « Content-Security-Policy ». Puis repasser à `false`.
- [ ] En-têtes : `curl -I https://<domaine>/` doit montrer `Content-Security-Policy`, `Strict-Transport-Security`, `X-Frame-Options`.
- [ ] Mots de passe de l'extranet en production : 10 caractères minimum, majuscule, minuscule et chiffre.
- [ ] Déconnexion après inactivité : `SECURITY_IDLE_MINUTES` (60 par défaut). Pas d'option « Se souvenir de moi » (postes d'accueil partagés).
- [ ] Admin › Journal des connexions : à consulter régulièrement (échecs et blocages répétés = tentative d'intrusion). Le journal est purgé après 180 jours par la tâche planifiée.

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

## 8. Mise à jour du 5 novembre 2026 (notifications, devises, intégrité)

- [ ] `php artisan migrate` : 3 migrations (table `notifications`, taux du dollar dans `hotel_settings`, index de recherche sur `booking_requests` et `blocked_dates`). Sans la table `notifications`, la cloche reste vide et l'envoi échoue en silence (une ligne dans `storage/logs`).
- [ ] `.env` : `APP_TIMEZONE=Africa/Douala`. Les dates et heures déjà enregistrées (stockées en UTC) s'afficheront avec +1 h : c'est l'heure réelle.
- [ ] La purge des notifications lues (`notifications:prune`, 90 jours) passe par le cron existant `schedule:run` : rien à ajouter.
- [ ] Paramètres › taux du dollar : le saisir pour activer l'affichage en dollars (indicatif, avec sa date). L'euro utilise la parité fixe 1 € = 655,957 FCFA.
- [ ] `TRUSTED_PROXIES` : préférer la liste des IP du proxy à `*` quand le serveur n'est pas exclusivement joignable via ce proxy ; avec `*` et un accès direct, un visiteur peut falsifier `X-Forwarded-For` et contourner les limites de tentatives.
- [ ] Les montants en euros et dollars sont affichés seulement sur le site public (liste, fiche hébergement, recherche) ; les emails, factures, reçus et la page « Ma réservation » restent en FCFA.

## 9. Vitesse du site

Ce que le code fait déjà : site public sans l'éditeur de texte riche (le bundle `app.js` ne contient que Alpine et le calendrier ; `admin.js` ne se charge que dans l'extranet), police Figtree hébergée sur le site (aucune requête vers un autre domaine), images d'hébergement en vignettes, page Galerie en miniatures WebP.

À faire côté serveur :

- [ ] `npm run build` après chaque changement de style ou de script, puis vérifier que les fichiers `public/build/assets/app-*.js` et `admin-*.js` ont un nouveau nom (hash).
- [ ] `php artisan gallery:thumbnails` : crée `public/images/gallery/thumbs/*.webp` (environ 190 Ko -> 30 à 50 Ko par photo). À relancer seulement quand on ajoute des photos à la galerie ; `--force` pour tout refaire.
- [ ] `php artisan photos:optimize` pour les photos d'hébergement envoyées avant l'optimisation automatique.
- [ ] `php artisan optimize` (met en cache config, routes, vues, événements) à chaque déploiement.
- [ ] Compression : activer gzip (ou brotli) pour `text/html`, `text/css`, `application/javascript`, `application/json`, `image/svg+xml`. Le CSS fait environ 215 Ko brut : compressé, il est plusieurs fois plus léger.
- [ ] Cache navigateur : les fichiers de `/build/` ont un nom qui change à chaque build, donc on peut les garder un an. Exemple Nginx :

```nginx
location /build/ { expires 1y; add_header Cache-Control "public, immutable"; access_log off; }
location ~* \.(jpg|jpeg|png|webp|svg|ico|woff2)$ { expires 30d; add_header Cache-Control "public"; access_log off; }
```

- [ ] OPcache activé en production (`opcache.enable=1`, `opcache.validate_timestamps=0` puis `php artisan optimize` + rechargement de PHP-FPM à chaque déploiement).
- [ ] Sessions et cache : `SESSION_DRIVER=file` et `CACHE_STORE=file` sur un serveur unique (chaque visiteur, robots compris, crée une session ; en base de données c'est une écriture MySQL par visite). Passer à Redis si l'hébergement en propose.
- [ ] Envoi des emails : avec `QUEUE_CONNECTION=sync`, le client attend l'envoi SMTP après sa demande (1 à 5 secondes). Pour que la réponse soit immédiate : `QUEUE_CONNECTION=database` et un cron `* * * * * php artisan queue:work --stop-when-empty --max-time=55`.
- [ ] Cloudflare (si utilisé) : activer Brotli et le cache des fichiers statiques (les fichiers sont déjà minifiés par `npm run build`).

## 10. Mise à jour du 22 décembre 2026 (galerie, partenaires, textes du site)

- [ ] `php artisan migrate --force` : 3 migrations. Elles importent les photos et les partenaires, et remplacent les contacts fictifs par ceux du dépliant (les contacts déjà saisis sont conservés).
- [ ] `npm run build`, puis `php artisan optimize`.
- [ ] `php.ini` : `upload_max_filesize = 12M`, `post_max_size = 200M`, `max_file_uploads = 20`. Avec les valeurs par défaut (2 Mo et 8 Mo), l'envoi de photos de téléphone échoue. Nginx : `client_max_body_size 200m`.
- [ ] Extranet > Partenaires : envoyer les logos manquants. Vérifier que l'établissement a le droit d'afficher chaque logo.

## 11. Notifications push (22 décembre 2026)

- [ ] Le site doit être en **HTTPS** (obligatoire pour les notifications).
- [ ] `php artisan migrate --force`, puis `php artisan webpush:keys` : copier les deux lignes dans `.env` (une seule fois ; changer les clés désabonne tous les appareils). Puis `php artisan optimize`.
- [ ] Le cron `schedule:run` doit tourner : résumé à 7 h et relance des demandes sans réponse.
- [ ] Chaque membre de l'équipe : Mon profil > Notifications > « Activer sur cet appareil ». Sur iPhone, d'abord « Sur l'écran d'accueil » depuis Safari.

## 12. Tutoriel et suivi des ouvertures

- [ ] `php artisan migrate --force` (table `extranet_visits`). La purge a 90 jours passe par le cron existant.
- [ ] Informer le personnel que ses ouvertures de l'extranet (jour et heure) sont visibles par le gerant.

## 13. Emplacement

- [ ] `php artisan migrate --force` : ajoute la position et le lien Google Maps (modifiables dans Parametres).
