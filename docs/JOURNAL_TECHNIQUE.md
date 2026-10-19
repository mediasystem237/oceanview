# Journal technique — Ocean View Kribi

## 2026-10-19 — Breeze scaffoldait Tailwind v3 malgré un projet v4

**Symptôme** : après `composer require laravel/breeze --dev` + `php artisan breeze:install blade`, le projet contenait `tailwind.config.js`, `postcss.config.js` et des directives `@tailwind base/components/utilities` dans `app.css`, alors que `package.json` listait déjà `@tailwindcss/vite@^4` et `tailwindcss@^3.1.0` en même temps (versions incohérentes).

**Cause racine** : le stack Blade de `laravel/breeze` génère encore sa config historique Tailwind v3, indépendamment de la version de Tailwind déjà présente dans le squelette Laravel 13. Rien ne prévient qu'il faut migrer manuellement vers la syntaxe v4 après l'install.

**Correctif** :
- Suppression de `tailwind.config.js` et `postcss.config.js`.
- `resources/css/app.css` réécrit en syntaxe v4 : `@import "tailwindcss";` + `@source` + `@plugin "daisyui"` (thème custom `oceanview`) + `@plugin "@tailwindcss/typography"`.
- Ajout du plugin `@tailwindcss/vite` dans `vite.config.js`.
- `package.json` : retrait de `tailwindcss@^3`, `autoprefixer`, `@tailwindcss/forms` ; `tailwindcss` repassé en `^4`.

**Leçon réutilisable** : après tout `breeze:install` (ou tout scaffold tiers) sur un projet Tailwind v4, vérifier systématiquement `app.css`, `vite.config.js` et `package.json` avant d'aller plus loin — ne jamais supposer que le scaffold respecte la version déjà en place.

## 2026-10-19 — Tests en échec : `Call to undefined method Model::factory()`

**Symptôme** : tous les tests utilisant `Unit::factory()` / `BookingRequest::factory()` échouaient avec une erreur de méthode indéfinie.

**Cause racine** : les modèles métier (`Unit`, `BookingRequest`, `BlockedDate`) avaient été créés sans le trait `Illuminate\Database\Eloquent\Factories\HasFactory`, indispensable pour exposer `Model::factory()`.

**Correctif** : ajout de `use HasFactory;` sur les trois modèles.

**Leçon réutilisable** : ajouter `HasFactory` par défaut sur tout nouveau modèle Eloquent dès sa création (même sans factory écrite tout de suite), pas seulement a posteriori quand un test le réclame.

## 2026-10-19 — Tests en échec 500 : `ViteManifestNotFoundException`

**Symptôme** : toute page de test passant par un layout (`@vite(...)`) renvoyait un 500 avec `Vite manifest not found at: public/build/manifest.json`.

**Cause racine** : `@vite()` a besoin soit du serveur de dev Vite actif, soit d'un build (`npm run build`) généré. Aucun des deux n'existe dans l'environnement de test par défaut.

**Correctif** : ajout de `$this->withoutVite();` dans `tests/TestCase::setUp()` — désactive la résolution réelle des assets Vite pendant les tests, sans affecter le rendu en développement/production.

**Leçon réutilisable** : configurer `withoutVite()` dans `TestCase` dès l'initialisation d'un projet Blade + Vite, avant même d'écrire les premiers tests de rendu de page — évite une série d'échecs en cascade qui masquent les vraies régressions.

## Bonnes pratiques validées sur ce projet

- Réservation sans paiement en ligne (demande → validation manuelle gérant) : cf. `docs/DESIGN_SITE_RESERVATION.md` pour le détail des décisions.
- TipTap : instance `Editor` gardée en closure JS (`resources/js/rich-text-editor.js`), jamais dans une propriété Alpine réactive — conforme à la checklist anti-bug du projet.
- Pagination et composants de formulaire : DaisyUI v5 partout (`pagination.daisyui`, `fieldset`/`fieldset-legend`, pas de classes v4 dépréciées).

## 2026-10-19 — Invitation : champs ignorés silencieusement (`#[Fillable]`)

**Symptôme** : un utilisateur invité n'apparaissait jamais « en attente » ; `invitation_token` restait vide après `User::create([...])`.

**Cause racine** : Laravel 13 déclare les champs autorisés via l'attribut PHP `#[Fillable([...])]` sur `User`. Les clés absentes de cette liste sont ignorées **sans erreur** par `create()` / `update()`.

**Correctif** : ajout de `invited_by`, `invitation_token`, `invitation_expires_at`, `invitation_accepted_at` à `#[Fillable]`.

**Leçon réutilisable** : à chaque nouvelle colonne, mettre à jour `$fillable` / `#[Fillable]` dans le même commit, et tester la valeur réellement persistée (`fresh()`), pas seulement la redirection.

## 2026-10-19 — Paramètres en base : surcharge de config au boot = valeurs figées

**Symptôme** : après modification des paramètres hôtel dans l'admin, la page d'accueil affichait encore l'ancienne valeur dans le même cycle de test.

**Cause racine** : `config([...])` était appliqué dans `AppServiceProvider::boot()`, exécuté une seule fois par instance d'application (un worker long ou un test réutilise la même instance).

**Correctif** : middleware `LoadHotelSettings` (groupe `web`) qui recharge la ligne `hotel_settings` à chaque requête.

**Leçon réutilisable** : toute donnée modifiable à chaud ne doit pas être injectée au boot ; la charger par requête (middleware) ou à la lecture.

## 2026-10-19 — Suppression d'un hébergement = perte de l'historique financier

**Symptôme (évité)** : la clé étrangère `booking_requests.unit_id` est en `cascadeOnDelete` ; avec l'ajout des paiements (eux aussi en cascade), supprimer un hébergement aurait effacé réservations, encaissements et reçus.

**Correctif** : `Admin\UnitController::destroy` refuse la suppression dès qu'il existe une réservation ; on désactive l'hébergement (« Visible sur le site ») à la place.

**Leçon réutilisable** : dès qu'une table porte des données comptables, revoir toutes les cascades en amont ; préférer l'archivage à la suppression.

## Bonnes pratiques validées — gestion des réservations

- Toute règle métier de réservation (création, transitions, disponibilité, emails) passe par `App\Services\ReservationService` : le site public et l'admin appliquent exactement les mêmes règles.
- Machine à états déclarée dans `config/reservations.php` (`transitions`) ; chaque changement est historisé (`booking_status_changes`).
- Montant figé à la création (`total_amount` = nuits × tarif) : un changement de tarif ultérieur ne modifie pas les réservations passées.
- Statut de paiement **calculé** à partir des encaissements (jamais stocké) : impossible d'avoir un statut incohérent avec les paiements.
- Rapports : un seul calcul (`App\Reports\*::build()`) rendu en HTML, Excel et PDF → les trois formats concordent par construction.

## 2026-10-19 — Site en français, messages d'erreur en anglais

**Symptôme** : avec `APP_LOCALE=fr`, les erreurs de formulaire s'affichaient en anglais (« The name field is required. »).

**Cause racine** : Laravel n'embarque que les traductions anglaises. Sans dossier `lang/fr/`, toute locale non fournie retombe sur l'anglais, sans erreur ni avertissement.

**Correctif** : `lang/fr/{validation,auth,passwords,pagination}.php` (avec noms de champs lisibles dans `attributes`), et `lang/en.json` pour la version anglaise du site public (clés = phrases françaises). Script d'extraction des clés `__()` pour vérifier qu'aucune phrase n'est sans traduction.

**Leçon réutilisable** : sur tout projet Laravel non anglophone, créer `lang/<locale>/validation.php` dès le premier formulaire, et tester un message d'erreur réel (`assertSessionHasErrors(['name' => 'Le champ nom est obligatoire.'])`).

## 2026-10-19 — Composer sous Windows : le `^` disparaît

**Symptôme** : `composer require pkg:^3.1` installait/visait la version exacte `3.1` (incompatible Laravel 13), puis l'autoloader n'était pas régénéré.

**Cause racine** : `composer` est un script `.bat` ; pour `cmd.exe`, `^` est le caractère d'échappement et il est supprimé avant d'atteindre Composer.

**Correctif** : `composer require vendor/pkg` sans contrainte (Composer écrit lui-même `^x.y`), ou contrainte entre guillemets.

**Leçon réutilisable** : sous Windows, ne jamais donner de contrainte `^` non quotée dans une commande Composer.

## 2026-10-19 — Tous les emails plantaient à l'envoi (masqué par `Mail::fake`)

**Symptôme** : découvert en testant une vraie demande de réservation sans `Mail::fake()` : erreur 500 `No hint path defined for [mail]`. En production, chaque demande de réservation, confirmation, invitation et message de contact aurait échoué dès le SMTP configuré.

**Cause racine** : les gabarits utilisent les composants `<x-mail::message>`, `<x-mail::panel>`, `<x-mail::button>`, qui n'existent que dans un rendu **markdown**. Les Mailables déclaraient `new Content(view: ...)` au lieu de `markdown: ...`. Tous les tests utilisaient `Mail::fake()`, qui n'effectue jamais le rendu des gabarits.

**Correctif** : `Content(markdown: 'emails....')` sur les 4 Mailables + `EmailRenderingTest` qui appelle `->render()` sur chaque email et envoie une vraie demande avec le mailer `array`.

**Leçon réutilisable** : `Mail::fake()` vérifie qu'un email est *envoyé*, pas qu'il est *affichable*. Toujours avoir au moins un test qui fait `->render()` de chaque Mailable.

## 2026-10-19 — `trans_choice()` renvoyait de l'anglais sur le site français

**Symptôme** : « 2 accommodations available » affiché sur la version française.

**Cause racine** : les clés de traduction sont les phrases françaises et seul `lang/en.json` existe. `__()` renvoie la clé (donc le français) quand la locale n'a pas de traduction, mais `trans_choice()` vérifie d'abord si la clé existe pour la locale courante et, sinon, **bascule sur la locale de secours** (`en`).

**Correctif** : `lang/fr.json` contenant les clés utilisées avec `trans_choice()` (traduites à l'identique).

**Leçon réutilisable** : avec des clés en langue source, toute phrase passée à `trans_choice()` doit aussi exister dans `<locale source>.json`.

## 2026-10-19 — Fichier vidé par un `preg_replace` en échec

**Symptôme** : `units/show.blade.php` réduit à 0 octet après un script de remplacement.

**Cause racine** : regex invalide (échappement cassé par le shell) → `preg_replace_callback()` renvoie `null`, et `file_put_contents($file, null)` écrit un fichier vide.

**Correctif** : fichier restauré ; scripts de transformation écrits dans des fichiers PHP (pas via `php -r` dans le shell) avec mode `--dry-run`.

**Leçon réutilisable** : dans tout script qui réécrit des fichiers, refuser d'écrire si le résultat est `null` ou vide, et passer d'abord en `--dry-run`.

## 2026-10-19 — Bonne pratique : un email ne doit jamais faire perdre une réservation

**Contexte** : la demande de réservation déclenche deux emails (gérant + accusé de réception client). Avec un SMTP mal configuré en production, `Mail::send()` lève une exception *après* l'enregistrement : le client voit une page d'erreur, recommence, et crée des doublons.

**Pratique retenue** : l'enregistrement d'abord, puis chaque email dans un `try/catch` qui journalise (`Log::error`) sans interrompre la redirection (`BookingRequestController::sendQuietly()`, et idem pour l'email de statut dans `ReservationService::transition()`). Test dédié : mailer SMTP injoignable → la réservation est bien en base.

**Accès client sans compte** : la page « Gérer ma réservation » est protégée par une URL signée (`URL::signedRoute`), retrouvable via référence + email (comparaison insensible à la casse, `throttle`). Pas de mot de passe à gérer, pas d'ID devinable.

**Leçon réutilisable** : tout effet de bord externe (email, SMS, webhook) déclenché après une écriture métier doit être non bloquant — ou mis en file d'attente.

## 2026-10-19 — JSON-LD cassé : Blade compile `'@context'` comme une directive

**Symptôme** : dans le `<head>`, le bloc `application/ld+json` contenait `{"<?php $__contextArgs = []; ...` au lieu de `{"@context":"https://schema.org"`. Données structurées invalides pour Google, sans aucune erreur visible.

**Cause racine** : Laravel 12+/13 a une directive Blade `@context` (Context facade). Le compilateur de directives parcourt **tout** le texte du gabarit, y compris l'intérieur de `{!! ... !!}` : la chaîne PHP `'@context'` a été remplacée par le code de la directive.

**Correctif** : construire le tableau dans un bloc `@php ... @endphp` (contenu brut, non compilé), puis `{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}`. Test `test_structured_data_is_valid_json_ld` qui décode le JSON-LD de la page.

**Leçon réutilisable** : dans un gabarit Blade, toute chaîne commençant par `@` suivie d'un nom de directive (`@context`, `@json`, `@class`, `@env`...) est un piège — même entre guillemets. Mettre ces littéraux dans un bloc `@php` ou une classe PHP. Attention aussi : un commentaire Blade contenant le mot `@php` ouvre un bloc PHP brut.

## 2026-10-19 — Bonne pratique : photos optimisées à l'upload (GD)

Toute photo (hébergement, image d'accueil) passe par `App\Services\ImageOptimizer` : orientation EXIF corrigée, largeur max 1920 px, JPEG qualité 80 progressif, vignette 640 px pour les cartes/listes (`unit_photos.thumb_path`). Une photo de téléphone de 6 Mo tombe à ~300 Ko. Format illisible par GD (HEIC) : on garde l'original plutôt que de refuser. Photos existantes : `php artisan photos:optimize` (avec `--dry-run`), idempotent (remplacement seulement si gain > 10 %).

## 2026-10-19 — Calendrier des disponibilités : colonnes de largeurs inégales

**Symptôme** : dans la grille 14 j / 30 j, certaines colonnes de jours étaient plus larges que d'autres, les noms des clients élargissaient la case d'arrivée, et un séjour apparaissait comme une suite de cases (deux séjours consécutifs se confondaient).

**Cause racine** : un `<table>` en `table-layout: auto` dimensionne chaque colonne d'après son contenu le plus large. Le nom du client dans la case d'arrivée (même avec `truncate`) et les prix (« 36,9k ») comptaient dans ce calcul ; `min-w-12` fixait un minimum, pas une largeur. Et une case par nuit ne peut pas représenter un séjour continu.

**Correctif** : grille CSS (`.avail-grid`, `.avail-days` : `repeat(N, minmax(0, 1fr))`, 44 px minimum par jour) ; les séjours sont des barres en position absolue (`--l` / `--r` en « unités de colonne », 0,5 = milieu : arrivée l'après-midi, départ le matin), avec 2 px de retrait de chaque côté pour séparer deux séjours qui se suivent. Règle « nuit vendue » centralisée dans `App\Support\NightOccupancy`, utilisée par la grille, ses totaux et l'API publique du calendrier (test qui compare les deux).

**Leçon réutilisable** : pour un planning, ne jamais laisser le contenu dimensionner les colonnes : grille à colonnes fixes + éléments positionnés par-dessus. Une seule fonction pour « est-ce occupé ? », sinon le total « Libres », l'infobulle et l'API finissent par diverger.

## 2026-10-19 — DaisyUI v5 : les textes d'aide `.label` débordent

**Symptôme** : page Paramètres, les phrases d'aide sous les champs sortaient de la carte ; le formulaire n'occupait que la moitié de l'écran.

**Cause racine** : en DaisyUI v5, `.label` applique `white-space: nowrap` (pensé pour de courts libellés). Les phrases longues ne revenaient pas à la ligne. La demi-largeur venait d'un `max-w-3xl` sur le formulaire.

**Correctif** : `class="label whitespace-normal"` pour toute aide de plus de quelques mots ; page restructurée en sections pleine largeur (sommaire collant, titre et explication à gauche, champs à droite, barre d'enregistrement collante).

**Leçon réutilisable** : `.label` = libellé court. Pour une phrase d'aide : `label whitespace-normal`, ou un simple `<p class="text-xs text-base-content/60">`.

## 2026-10-20 — Bonne pratique : fichier clients rattaché automatiquement

Chaque réservation est rattachée à une fiche `guests` dans l'événement `saving` de `BookingRequest` : recherche par téléphone normalisé (`GuestIdentity::phone` : chiffres seuls, `00` retiré, `237` ajouté aux numéros camerounais à 9 chiffres), sinon par email en minuscules ; les dernières coordonnées connues l'emportent, un champ vide n'efface jamais une valeur existante. Les statistiques (séjours, nuits, montant réglé, no-shows) sont calculées depuis les réservations, jamais stockées. La migration rattrape les réservations existantes (plus anciennes d'abord).

**Leçon réutilisable** : pour dédoublonner des clients saisis par des humains, normaliser avant de comparer (le même numéro arrive sous 4 formes) et faire le rattachement à un seul endroit (événement du modèle), pas dans chaque contrôleur.

## 2026-10-20 — Sécurité : CSP compatible Alpine, sans gestionnaires inline

**Contexte** : une Content-Security-Policy stricte bloque les attributs `onclick="..."`, `onsubmit="return confirm(...)"` (16 occurrences dans 7 vues) : boutons de modale et confirmations de suppression seraient devenus muets en production, sans erreur côté serveur.

**Correctif** : remplacement mécanique (script avec `--dry-run`, audit des résidus à 0) par `data-confirm`, `data-open-dialog`, `data-close-dialog`, `data-autosubmit`, gérés par un écouteur délégué unique (`resources/js/ui-actions.js`). Test `test_views_contain_no_inline_event_handlers` qui échoue si un `on*=` réapparaît. CSP uniquement en production (le serveur Vite de dev sert les scripts depuis une autre origine), avec `'unsafe-eval'` requis par Alpine (build standard) et un mode `Report-Only` pour la première semaine.

**Autres choix** : journal des connexions écrit explicitement dans `LoginRequest` (pas via l'événement `Login`, qui se déclenche aussi pour un compte désactivé qu'on déconnecte aussitôt) ; « Se souvenir de moi » supprimé, sinon le cookie de reconnexion contourne la déconnexion après inactivité ; `Cache-Control: no-store` sur l'extranet et la page client signée.

**Leçon réutilisable** : avant d'activer une CSP, inventorier les `on*=` et `<script>` inline et les verrouiller par un test ; activer d'abord en `Report-Only`.
