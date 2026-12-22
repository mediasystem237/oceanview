<?php

return [
    'name' => env('HOTEL_NAME', 'Ocean View Kribi'),
    'tagline' => env('HOTEL_TAGLINE', 'You are Welcome'),
    'whatsapp' => env('HOTEL_WHATSAPP', '237683191331'),
    'phone_display' => env('HOTEL_PHONE_DISPLAY', '+237 683 19 13 31'),
    'phone_secondary' => env('HOTEL_PHONE_SECONDARY', '+237 672 27 65 77'),
    'email' => env('HOTEL_EMAIL', 'oceanviewkribi@gmail.com'),
    'address' => env('HOTEL_ADDRESS', 'Kribi, à 200 m après le carrefour Tara Plage, direction les chutes'),
    'instagram_url' => env('HOTEL_INSTAGRAM_URL'),
    'google_maps_embed_url' => env('HOTEL_GOOGLE_MAPS_EMBED_URL') ?: 'https://maps.google.com/maps?cid=9470621968131598948&z=16&hl=fr&output=embed',
    // "latitude,longitude" and Google Maps listing of the hotel (checked in December 2026).
    'coordinates' => '2.9045622,9.9026639',
    'map_url' => 'https://maps.google.com/?cid=9470621968131598948',
    'services' => ['wifi', 'room_service', 'direct_beach', 'projector', 'terrace', 'security_24h', 'restaurant', 'bar', 'pool', 'garden', 'parking'],
    'leisure' => ['pool_party', 'board_games', 'quad', 'petanque', 'bike', 'darts', 'billiards', 'guided_tour'],
    'texts' => [],
    'hero_images' => [],
    'default_hero_images' => ['gallery-09.jpg', 'gallery-02.jpg', 'gallery-14.jpg', 'gallery-10.jpg', 'gallery-08.jpg'],
    'about_image' => null,
    'default_about_image' => 'images/gallery/gallery-10.jpg',
    // Keys are stored in gallery_photos.category: rename labels only.
    'gallery_categories' => [
        'exterieur' => ['fr' => 'Extérieur et vue', 'en' => 'Outdoors and views'],
        'piscine' => ['fr' => 'Piscine', 'en' => 'Pool'],
        'hebergements' => ['fr' => 'Hébergements', 'en' => 'Rooms and apartments'],
        'activites' => ['fr' => 'Activités', 'en' => 'Activities'],
        'restaurant' => ['fr' => 'Restaurant et bar', 'en' => 'Restaurant and bar'],
        'ambiance' => ['fr' => 'Ambiance', 'en' => 'Atmosphere'],
    ],
    'hero_interval_seconds' => 6,
];
