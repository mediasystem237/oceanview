<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->string('coordinates', 50)->nullable()->after('address');
            $table->string('map_url', 500)->nullable()->after('coordinates');
        });

        // Position checked on the hotel's Google Maps listing. An embed link typed by the manager is kept.
        DB::table('hotel_settings')->update([
            'coordinates' => config('hotel.coordinates'),
            'map_url' => config('hotel.map_url'),
        ]);
        DB::table('hotel_settings')
            ->where(fn ($q) => $q->whereNull('google_maps_embed_url')->orWhere('google_maps_embed_url', ''))
            ->update(['google_maps_embed_url' => config('hotel.google_maps_embed_url')]);
    }

    public function down(): void
    {
        Schema::table('hotel_settings', fn (Blueprint $table) => $table->dropColumn(['coordinates', 'map_url']));
    }
};
