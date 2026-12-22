<?php

namespace App\Http\Middleware;

use App\Models\HotelSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class LoadHotelSettings
{
    /**
     * Hotel contact details and the admin notification address live in the
     * `hotel_settings` table so the manager can edit them from the dashboard.
     * Views and mailables keep reading config('hotel.*') / config('mail.admin_address')
     * unchanged — this refreshes those values from the database on every request,
     * so an update from the admin takes effect immediately.
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            if ($settings = HotelSetting::cached()) {
                config([
                    'hotel.name' => $settings->name,
                    'hotel.tagline' => $settings->tagline,
                    'hotel.whatsapp' => $settings->whatsapp,
                    'hotel.phone_display' => $settings->phone_display,
                    'hotel.phone_secondary' => $settings->phone_secondary,
                    'hotel.texts' => $settings->texts ?? [],
                    'hotel.email' => $settings->email,
                    'hotel.address' => $settings->address,
                    'hotel.coordinates' => $settings->coordinates,
                    'hotel.map_url' => $settings->map_url,
                    'hotel.instagram_url' => $settings->instagram_url,
                    'hotel.google_maps_embed_url' => $settings->google_maps_embed_url,
                    'hotel.services' => $settings->services ?? [],
                    'hotel.leisure' => $settings->leisure ?? [],
                    'hotel.about_image' => $settings->about_image,
                    'hotel.hero_images' => $settings->hero_images ?? [],
                    'hotel.cancellation_policy' => $settings->cancellation_policy,
                    'hotel.house_rules' => $settings->house_rules,
                    'hotel.payment_instructions' => $settings->payment_instructions,
                    'hotel.deposit_percentage' => $settings->deposit_percentage,
                    'hotel.usd_rate' => $settings->usd_rate,
                    'hotel.usd_rate_updated_at' => $settings->usd_rate_updated_at?->toDateString(),
                    'mail.admin_address' => $settings->admin_notification_email ?: config('mail.admin_address'),
                ]);
            }
        } catch (\Throwable) {
            // Table not migrated yet (fresh install) — keep config() defaults.
        }

        return $next($request);
    }
}
