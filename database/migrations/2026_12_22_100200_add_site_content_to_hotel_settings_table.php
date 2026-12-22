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
            $table->json('texts')->nullable()->after('tagline');
            $table->string('about_image')->nullable()->after('hero_images');
            $table->string('phone_secondary')->nullable()->after('phone_display');
            $table->json('leisure')->nullable()->after('services');
        });

        // Settings saved before this change: replace only the placeholder contacts, keep anything the manager typed.
        foreach (DB::table('hotel_settings')->get() as $row) {
            $update = [
                'leisure' => json_encode(array_keys(config('amenities.leisure'))),
                'services' => json_encode(array_values(array_unique([
                    ...(json_decode($row->services ?? '[]', true) ?: []),
                    'wifi', 'room_service', 'direct_beach', 'projector', 'terrace', 'security_24h',
                ]))),
            ];

            $placeholders = [
                'whatsapp' => ['237600000000', '237683191331'],
                'phone_display' => ['+237 6XX XXX XXX', '+237 683 19 13 31'],
                'email' => ['contact@oceanviewkribi.com', 'oceanviewkribi@gmail.com'],
                'address' => ['Kribi, Cameroun', 'Kribi, à 200 m après le carrefour Tara Plage, direction les chutes'],
            ];
            foreach ($placeholders as $column => [$old, $new]) {
                if (blank($row->{$column}) || $row->{$column} === $old) {
                    $update[$column] = $new;
                }
            }
            if (($update['phone_display'] ?? null) !== null) {
                $update['phone_secondary'] = '+237 672 27 65 77';
            }

            DB::table('hotel_settings')->where('id', $row->id)->update($update);
        }
    }

    public function down(): void
    {
        Schema::table('hotel_settings', function (Blueprint $table) {
            $table->dropColumn(['texts', 'about_image', 'phone_secondary', 'leisure']);
        });
    }
};
