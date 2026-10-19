<?php

/*
| Labels and business rules for reservation management.
| Keys are stored in the database — never rename a key, only its label.
*/

return [

    'statuses' => [
        'pending' => ['label' => 'En attente', 'badge' => 'badge-warning'],
        'confirmed' => ['label' => 'Confirmée', 'badge' => 'badge-info'],
        'checked_in' => ['label' => 'Arrivé', 'badge' => 'badge-success'],
        'checked_out' => ['label' => 'Parti', 'badge' => 'badge-neutral'],
        'cancelled' => ['label' => 'Annulée', 'badge' => 'badge-error badge-outline'],
        'no_show' => ['label' => 'No-show', 'badge' => 'badge-error'],
        'refused' => ['label' => 'Refusée', 'badge' => 'badge-ghost'],
    ],

    // from => [allowed targets]
    'transitions' => [
        'pending' => ['confirmed', 'refused', 'cancelled'],
        'confirmed' => ['checked_in', 'cancelled', 'no_show'],
        'checked_in' => ['checked_out'],
        'checked_out' => [],
        'cancelled' => [],
        'no_show' => [],
        'refused' => [],
    ],

    'transition_labels' => [
        'confirmed' => 'Confirmer',
        'refused' => 'Refuser',
        'checked_in' => 'Enregistrer l\'arrivée',
        'checked_out' => 'Enregistrer le départ',
        'cancelled' => 'Annuler',
        'no_show' => 'Marquer no-show',
    ],

    'sources' => [
        'website' => 'Site web',
        'phone' => 'Téléphone',
        'whatsapp' => 'WhatsApp',
        'walk_in' => 'Sur place',
        'booking_com' => 'Booking.com',
        'airbnb' => 'Airbnb',
        'other' => 'Autre',
    ],

    'payment_methods' => [
        'cash' => 'Espèces',
        'mtn_momo' => 'MTN Mobile Money',
        'orange_money' => 'Orange Money',
        'bank_transfer' => 'Virement bancaire',
        'card' => 'Carte bancaire (sur place)',
        'other' => 'Autre',
    ],

    /* Guest file flags, set by the manager. */
    'guest_flags' => [
        'vip' => ['label' => 'Client VIP', 'badge' => 'badge-accent'],
        'watch' => ['label' => 'À surveiller', 'badge' => 'badge-warning'],
        'blacklist' => ['label' => 'Liste noire', 'badge' => 'badge-error'],
    ],

    /* Extras billed on the stay invoice, on top of the accommodation. */
    'charge_categories' => [
        'restaurant' => 'Restaurant',
        'bar' => 'Bar',
        'room_service' => 'Service en chambre',
        'laundry' => 'Blanchisserie',
        'transfer' => 'Transfert / transport',
        'excursion' => 'Excursion / activité',
        'extra_bed' => 'Lit d\'appoint',
        'damage' => 'Dégâts / casse',
        'other' => 'Autre',
    ],

    'payment_statuses' => [
        'unpaid' => ['label' => 'Impayé', 'badge' => 'badge-error badge-outline'],
        'partial' => ['label' => 'Acompte versé', 'badge' => 'badge-warning'],
        'paid' => ['label' => 'Soldé', 'badge' => 'badge-success'],
        'overpaid' => ['label' => 'Trop-perçu', 'badge' => 'badge-info'],
        'not_priced' => ['label' => 'Montant à définir', 'badge' => 'badge-ghost'],
    ],

    'id_types' => [
        'cni' => 'CNI',
        'passport' => 'Passeport',
        'residence_permit' => 'Carte de séjour',
        'driving_licence' => 'Permis de conduire',
        'other' => 'Autre',
    ],

    'cancelled_by' => [
        'guest' => 'À la demande du client',
        'hotel' => 'Par l\'établissement',
    ],

    'note_types' => [
        'note' => 'Note interne',
        'incident' => 'Incident',
    ],

    'incident_categories' => [
        'damage' => 'Dégâts / casse',
        'complaint' => 'Réclamation du client',
        'payment_dispute' => 'Litige de paiement',
        'behaviour' => 'Comportement',
        'noise' => 'Nuisances',
        'other' => 'Autre',
    ],

];
