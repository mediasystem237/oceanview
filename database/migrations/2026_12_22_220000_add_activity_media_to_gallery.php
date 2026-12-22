<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** [file, thumbnail or video poster, category], in images/gallery. */
    private const MEDIA = [
        ['activite-01.jpg', 'activite-01-thumb.jpg', 'activites'],
        ['activite-02.jpg', 'activite-02-thumb.jpg', 'activites'],
        ['activite-03.jpg', 'activite-03-thumb.jpg', 'activites'],
        ['activite-04.jpg', 'activite-04-thumb.jpg', 'activites'],
        ['activite-05.jpg', 'activite-05-thumb.jpg', 'activites'],
        ['activite-06.jpg', 'activite-06-thumb.jpg', 'activites'],
        ['activite-07.jpg', 'activite-07-thumb.jpg', 'restaurant'],
        ['activite-08.jpg', 'activite-08-thumb.jpg', 'restaurant'],
        ['activite-09.jpg', 'activite-09-thumb.jpg', 'piscine'],
        ['activite-10.jpg', 'activite-10-thumb.jpg', 'exterieur'],
        ['activite-11.jpg', 'activite-11-thumb.jpg', 'exterieur'],
        ['activite-12.jpg', 'activite-12-thumb.jpg', 'ambiance'],
        ['activite-13.jpg', 'activite-13-thumb.jpg', 'hebergements'],
        ['activite-14.jpg', 'activite-14-thumb.jpg', 'hebergements'],
        ['activite-15.jpg', 'activite-15-thumb.jpg', 'hebergements'],
        ['activite-16.jpg', 'activite-16-thumb.jpg', 'hebergements'],
        ['activite-17.jpg', 'activite-17-thumb.jpg', 'hebergements'],
        ['activite-video-1.mp4', 'activite-video-1-poster.jpg', 'activites'],
        ['activite-video-2.mp4', 'activite-video-2-poster.jpg', 'activites'],
        ['activite-video-3.mp4', 'activite-video-3-poster.jpg', 'activites'],
        ['activite-video-4.mp4', 'activite-video-4-poster.jpg', 'activites'],
        ['activite-video-5.mp4', 'activite-video-5-poster.jpg', 'activites'],
    ];

    public function up(): void
    {
        $order = (int) DB::table('gallery_photos')->max('sort_order');

        foreach (self::MEDIA as [$file, $thumb, $category]) {
            DB::table('gallery_photos')->insert([
                'path' => 'images/gallery/'.$file,
                'thumb_path' => 'images/gallery/'.$thumb,
                'category' => $category,
                'sort_order' => ++$order,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('gallery_photos')
            ->whereIn('path', array_map(fn ($media) => 'images/gallery/'.$media[0], self::MEDIA))
            ->delete();
    }
};
