<?php

return [
    /* Keys identifying this site to the push services: generate with `php artisan webpush:keys`. */
    'public_key' => env('VAPID_PUBLIC_KEY'),
    'private_key' => env('VAPID_PRIVATE_KEY'),
    'subject' => env('VAPID_SUBJECT') ?: 'mailto:'.env('MAIL_FROM_ADDRESS', 'oceanviewkribi@gmail.com'),

    /*
    | A subscription's endpoint comes from the browser: only these push services are
    | accepted, so the server can never be made to call an arbitrary address.
    */
    'allowed_hosts' => [
        'fcm.googleapis.com',
        'updates.push.services.mozilla.com',
        '.push.services.mozilla.com',
        '.notify.windows.com',
        '.push.apple.com',
    ],

    /* Alerts each user can switch on or off from their profile. */
    'types' => [
        'booking' => 'Nouvelle demande de réservation',
        'cancelled' => 'Annulation par un client',
        'contact' => 'Message du formulaire de contact',
        'digest' => 'Résumé du matin (arrivées, départs, demandes)',
        'reminder' => 'Relance des demandes sans réponse',
        'security' => 'Connexion bloquée (gérants)',
    ],
];
