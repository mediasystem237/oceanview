<?php

/*
| Selectable catalogs so the manager ticks boxes instead of typing.
| Keys are stored in the database — never rename a key, only its labels.
*/

return [

    'types' => [
        'appartement' => ['fr' => 'Appartement', 'en' => 'Apartment'],
        'chambre' => ['fr' => 'Chambre', 'en' => 'Room'],
    ],

    'unit' => [
        'rooms' => [
            'label' => ['fr' => 'Pièces', 'en' => 'Rooms'],
            'items' => [
                'bedroom' => ['fr' => 'Chambre séparée', 'en' => 'Separate bedroom'],
                'living_room' => ['fr' => 'Salon', 'en' => 'Living room'],
                'kitchenette' => ['fr' => 'Kitchenette équipée', 'en' => 'Equipped kitchenette'],
                'private_bathroom' => ['fr' => 'Salle de bain privée', 'en' => 'Private bathroom'],
                'guest_toilet' => ['fr' => 'Toilettes visiteurs', 'en' => 'Guest toilet'],
                'balcony' => ['fr' => 'Balcon / terrasse', 'en' => 'Balcony / terrace'],
            ],
        ],
        'bedding' => [
            'label' => ['fr' => 'Literie', 'en' => 'Bedding'],
            'items' => [
                'double_bed' => ['fr' => 'Lit double', 'en' => 'Double bed'],
                'twin_beds' => ['fr' => 'Deux lits simples', 'en' => 'Twin beds'],
                'sofa_bed' => ['fr' => 'Canapé-lit', 'en' => 'Sofa bed'],
                'baby_cot' => ['fr' => 'Lit bébé sur demande', 'en' => 'Baby cot on request'],
            ],
        ],
        'comfort' => [
            'label' => ['fr' => 'Confort', 'en' => 'Comfort'],
            'items' => [
                'air_conditioning' => ['fr' => 'Climatisation', 'en' => 'Air conditioning'],
                'wifi' => ['fr' => 'Wi-Fi', 'en' => 'Wi-Fi'],
                'tv' => ['fr' => 'Télévision', 'en' => 'TV'],
                'hot_water' => ['fr' => 'Eau chaude', 'en' => 'Hot water'],
                'fridge' => ['fr' => 'Réfrigérateur', 'en' => 'Fridge'],
                'safe' => ['fr' => 'Coffre-fort', 'en' => 'Safe'],
                'workspace' => ['fr' => 'Espace de travail', 'en' => 'Workspace'],
                'pool_view' => ['fr' => 'Vue piscine', 'en' => 'Pool view'],
            ],
        ],
        'included' => [
            'label' => ['fr' => 'Inclus', 'en' => 'Included'],
            'items' => [
                'housekeeping' => ['fr' => 'Ménage', 'en' => 'Housekeeping'],
                'linens' => ['fr' => 'Draps et serviettes', 'en' => 'Bed linen and towels'],
                'breakfast' => ['fr' => 'Petit-déjeuner', 'en' => 'Breakfast'],
            ],
        ],
    ],

    'type_defaults' => [
        'appartement' => [
            'bedroom', 'living_room', 'kitchenette', 'private_bathroom', 'guest_toilet',
            'double_bed', 'air_conditioning', 'wifi', 'tv', 'hot_water', 'fridge',
            'housekeeping', 'linens',
        ],
        'chambre' => [
            'kitchenette', 'private_bathroom',
            'double_bed', 'air_conditioning', 'wifi', 'tv', 'hot_water',
            'housekeeping', 'linens',
        ],
    ],

    'services' => [
        'wifi' => ['fr' => 'Wi-Fi', 'en' => 'Wi-Fi'],
        'direct_beach' => ['fr' => 'Accès direct à la plage', 'en' => 'Direct beach access'],
        'projector' => ['fr' => 'Écran projecteur Canal+', 'en' => 'Canal+ projector screen'],
        'terrace' => ['fr' => 'Terrasse panoramique', 'en' => 'Panoramic terrace'],
        'restaurant' => ['fr' => 'Restaurant', 'en' => 'Restaurant'],
        'bar' => ['fr' => 'Bar', 'en' => 'Bar'],
        'pool' => ['fr' => 'Piscine', 'en' => 'Swimming pool'],
        'garden' => ['fr' => 'Jardin', 'en' => 'Garden'],
        'reception_24h' => ['fr' => 'Réception 24h/24', 'en' => '24-hour reception'],
        'security_24h' => ['fr' => 'Sécurité 24h/24', 'en' => '24-hour security'],
        'parking' => ['fr' => 'Parking gratuit', 'en' => 'Free parking'],
        'generator' => ['fr' => 'Groupe électrogène', 'en' => 'Backup generator'],
        'room_service' => ['fr' => 'Service en chambre', 'en' => 'Room service'],
        'laundry' => ['fr' => 'Blanchisserie', 'en' => 'Laundry service'],
        'airport_shuttle' => ['fr' => 'Navette sur demande', 'en' => 'Shuttle on request'],
        'beach_access' => ['fr' => 'Plages à proximité', 'en' => 'Beaches nearby'],
    ],

    'leisure' => [
        'pool_party' => ['fr' => 'Piscine party', 'en' => 'Pool party'],
        'board_games' => ['fr' => 'Jeux de société', 'en' => 'Board games'],
        'quad' => ['fr' => 'Quad', 'en' => 'Quad biking'],
        'petanque' => ['fr' => 'Pétanque', 'en' => 'Petanque'],
        'bike' => ['fr' => 'Vélo', 'en' => 'Cycling'],
        'darts' => ['fr' => 'Fléchettes', 'en' => 'Darts'],
        'billiards' => ['fr' => 'Billard', 'en' => 'Billiards'],
        'guided_tour' => ['fr' => "Balade guidée sur le fleuve et l'océan", 'en' => 'Guided river and ocean trip'],
    ],

];
