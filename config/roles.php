<?php

/*
| Roles of the extranet and what each one can do.
| Displayed to the manager when inviting a user and on the users page;
| enforced by the `manager` middleware and controller checks.
*/

return [

    'roles' => [
        'manager' => [
            'label' => 'Gérant',
            'description' => 'Accès complet : réservations, tarifs, encaissements et remboursements, hébergements, rapports financiers, équipe et paramètres.',
            'badge' => 'badge-primary',
        ],
        'staff' => [
            'label' => 'Staff / Réception',
            'description' => 'Gestion du quotidien : demandes, arrivées et départs, encaissements, calendrier et registre des séjours. Pas d\'accès aux tarifs, remboursements ni rapports financiers.',
            'badge' => 'badge-ghost',
        ],
    ],

    // capability => [manager, staff]
    'capabilities' => [
        'Réservations' => [
            'Voir, confirmer, refuser les demandes' => [true, true],
            'Saisir une réservation (téléphone, sur place…)' => [true, true],
            'Arrivées, départs, no-shows, annulations' => [true, true],
            'Modifier le prix ou accorder une remise' => [true, false],
        ],
        'Encaissements' => [
            'Enregistrer un paiement et éditer un reçu' => [true, true],
            'Rembourser ou supprimer un encaissement' => [true, false],
        ],
        'Calendrier' => [
            'Grille des disponibilités' => [true, true],
            'Bloquer / débloquer des dates' => [true, true],
        ],
        'Rapports' => [
            'Registre des séjours' => [true, true],
            'Occupation, financier, no-shows et annulations' => [true, false],
        ],
        'Administration' => [
            'Créer et modifier les hébergements' => [true, false],
            'Paramètres de l\'hôtel et conditions' => [true, false],
            'Inviter et gérer les utilisateurs' => [true, false],
        ],
    ],

];
