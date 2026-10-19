<?php

namespace App\Console\Commands;

use App\Models\HotelSetting;
use App\Models\UnitPhoto;
use App\Services\ImageOptimizer;
use Illuminate\Console\Command;

/**
 * Optimizes photos uploaded before automatic optimization existed:
 * accommodation photos without a thumbnail, and the home page hero images.
 */
class OptimizePhotos extends Command
{
    protected $signature = 'photos:optimize {--dry-run}';

    protected $description = 'Redimensionne et compresse les photos existantes et génère les vignettes manquantes';

    public function handle(ImageOptimizer $images): int
    {
        $photos = UnitPhoto::whereNull('thumb_path')->get();
        $settings = HotelSetting::current();
        $heroImages = $settings->hero_images ?? [];

        if ($this->option('dry-run')) {
            $this->info($photos->count().' photo(s) d\'hébergement et '.count($heroImages).' image(s) d\'accueil seraient traitées.');

            return self::SUCCESS;
        }

        $saved = 0;
        $failed = 0;

        foreach ($photos as $photo) {
            $result = $images->optimizeExisting($photo->path);
            if (! $result) {
                $failed++;
                $this->warn('Illisible : '.$photo->path);

                continue;
            }
            $photo->update(['path' => $result['path'], 'thumb_path' => $result['thumb_path']]);
            $saved += $result['saved_bytes'];
        }

        $optimizedHero = [];
        foreach ($heroImages as $path) {
            $result = $images->optimizeExisting($path, withThumb: false);
            $optimizedHero[] = $result['path'] ?? $path;
            $saved += $result['saved_bytes'] ?? 0;
        }
        if ($heroImages) {
            $settings->update(['hero_images' => $optimizedHero]);
        }

        $this->info(sprintf(
            '%d photo(s) et %d image(s) d\'accueil traitées, %s Mo gagnés%s.',
            $photos->count() - $failed,
            count($heroImages),
            number_format($saved / 1048576, 1, ',', ' '),
            $failed ? ", {$failed} illisible(s)" : '',
        ));

        return self::SUCCESS;
    }
}
