<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Names from the hotel's leaflet. Logos are bundled only when the brand is unambiguous. */
    private const PARTNERS = [
        'L-Hybrid' => null,
        'Casino' => null,
        'Carrefour Market' => null,
        'Brussels Airlines' => 'brussels-airlines.png',
        'Air France' => 'air-france.png',
        'Turkish Airlines' => 'turkish-airlines.png',
        'Le Ribou' => null,
        'Famous' => null,
        'Hilton' => 'hilton.png',
        'Orca' => null,
        'Spectra' => null,
        'La Pizzeria' => null,
        'Village Noah' => null,
        'Golf Club de Yaoundé' => null,
        'Xanadou Lounge' => null,
    ];

    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo_path')->nullable();
            $table->string('url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        $order = 0;
        foreach (self::PARTNERS as $name => $logo) {
            DB::table('partners')->insert([
                'name' => $name,
                'logo_path' => $logo ? 'images/partners/'.$logo : null,
                'sort_order' => ++$order,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
