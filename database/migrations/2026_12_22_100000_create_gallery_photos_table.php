<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Photos shown until now by a fixed 1..43 loop, sorted by category. Left out:
     * exact duplicates (19-24, 30), logos (40, 42), off-topic or weak shots (16-18, 29, 39).
     */
    private const PHOTOS = [
        'exterieur' => [10, 9, 4, 7, 28],
        'piscine' => [2, 14, 12, 15, 31],
        'hebergements' => [11, 37, 33, 34, 35, 6, 25, 1, 3, 5, 32],
        'restaurant' => [8, 13],
        'ambiance' => [26, 27, 36, 38, 41, 43],
    ];

    public function up(): void
    {
        Schema::create('gallery_photos', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('thumb_path')->nullable();
            $table->string('category', 30)->nullable();
            $table->string('caption')->nullable();
            $table->string('caption_en')->nullable();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        $rows = [];
        foreach (self::PHOTOS as $category => $numbers) {
            foreach ($numbers as $number) {
                $rows[] = [
                    'path' => sprintf('images/gallery/gallery-%02d.jpg', $number),
                    'category' => $category,
                    'caption' => $number === 8 ? 'Votre pergola' : null,
                    'caption_en' => $number === 8 ? 'Your pergola' : null,
                    'sort_order' => count($rows) + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }
        DB::table('gallery_photos')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_photos');
    }
};
