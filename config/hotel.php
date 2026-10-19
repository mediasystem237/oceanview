<?php

return [
    'name' => env('HOTEL_NAME', 'Ocean View Kribi'),
    'tagline' => env('HOTEL_TAGLINE', 'You are Welcome'),
    'whatsapp' => env('HOTEL_WHATSAPP', '237600000000'),
    'phone_display' => env('HOTEL_PHONE_DISPLAY', '+237 6XX XXX XXX'),
    'email' => env('HOTEL_EMAIL', 'contact@oceanviewkribi.com'),
    'address' => env('HOTEL_ADDRESS', 'Kribi, Cameroun'),
    'instagram_url' => env('HOTEL_INSTAGRAM_URL'),
    'google_maps_embed_url' => env('HOTEL_GOOGLE_MAPS_EMBED_URL'),
    'services' => ['restaurant', 'bar', 'pool', 'garden', 'security_24h', 'parking', 'beach_access'],
    'hero_images' => [],
    'default_hero_images' => ['gallery-09.jpg', 'gallery-02.jpg', 'gallery-14.jpg', 'gallery-23.jpg', 'gallery-08.jpg'],
    'gallery_excluded' => [40, 42],
    'hero_interval_seconds' => 6,
];
