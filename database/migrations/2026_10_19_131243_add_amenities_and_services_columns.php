<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->json('amenities')->nullable()->after('description');
        });

        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->json('services')->nullable()->after('google_maps_embed_url');
        });

        DB::table('units')->where('type', 'studio')->update(['type' => 'appartement']);

        DB::table('hotel_settings')->whereNull('services')->update(['services' => json_encode(config('hotel.services', []))]);

        foreach (config('amenities.type_defaults', []) as $type => $amenities) {
            DB::table('units')
                ->where('type', $type)
                ->whereNull('amenities')
                ->update(['amenities' => json_encode($amenities)]);
        }
    }

    public function down(): void
    {
        DB::table('units')->where('type', 'appartement')->update(['type' => 'studio']);

        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->dropColumn('services');
        });

        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn('amenities');
        });
    }
};
