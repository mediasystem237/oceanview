<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HotelSetting extends Model
{
    protected $fillable = [
        'name',
        'tagline',
        'texts',
        'whatsapp',
        'phone_display',
        'phone_secondary',
        'email',
        'admin_notification_email',
        'address',
        'coordinates',
        'map_url',
        'instagram_url',
        'google_maps_embed_url',
        'services',
        'leisure',
        'hero_images',
        'about_image',
        'cancellation_policy',
        'house_rules',
        'payment_instructions',
        'deposit_percentage',
        'long_stay_nights',
        'long_stay_discount',
        'monthly_stay_nights',
        'monthly_stay_discount',
        'usd_rate',
        'usd_rate_updated_at',
    ];

    protected $casts = [
        'texts' => 'array',
        'services' => 'array',
        'leisure' => 'array',
        'hero_images' => 'array',
        'usd_rate' => 'decimal:4',
        'usd_rate_updated_at' => 'date:Y-m-d',
    ];

    /**
     * Public URLs of the homepage slideshow, falling back to bundled photos
     * until the manager uploads their own.
     */
    public static function heroImageUrls(?array $paths): array
    {
        if (! empty($paths)) {
            return array_map(fn ($path) => asset('storage/'.$path), $paths);
        }

        return array_map(
            fn ($file) => asset('images/gallery/'.$file),
            config('hotel.default_hero_images'),
        );
    }

    /** The settings row, read once per request / queued job (null on a fresh install without the table). */
    public static function cached(): ?self
    {
        return app('hotel.settings');
    }

    protected static function booted(): void
    {
        $forget = fn () => app()->forgetInstance('hotel.settings');
        static::saved($forget);
        static::deleted($forget);
    }

    /**
     * Get the single settings row, creating it from config defaults if missing.
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'name' => config('hotel.name'),
            'tagline' => config('hotel.tagline'),
            'whatsapp' => config('hotel.whatsapp'),
            'phone_display' => config('hotel.phone_display'),
            'phone_secondary' => config('hotel.phone_secondary'),
            'email' => config('hotel.email'),
            'admin_notification_email' => config('mail.admin_address'),
            'address' => config('hotel.address'),
            'coordinates' => config('hotel.coordinates'),
            'map_url' => config('hotel.map_url'),
            'instagram_url' => config('hotel.instagram_url'),
            'google_maps_embed_url' => config('hotel.google_maps_embed_url'),
            'services' => config('hotel.services'),
            'leisure' => config('hotel.leisure'),
        ]);
    }
}
