<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * The gallery page used to load every original photo (about 190 KB each, 43 photos).
 * This writes a small WebP copy of each one in a `thumbs` folder next to the originals;
 * the page uses it when it exists and falls back to the original otherwise.
 */
class GalleryThumbnails extends Command
{
    protected $signature = 'gallery:thumbnails {--path= : Folder holding the originals (default: public/images/gallery)} {--width=720} {--quality=78} {--force : Rebuild existing thumbnails}';

    protected $description = 'Génère des miniatures WebP légères pour la page Galerie';

    public function handle(): int
    {
        if (! function_exists('imagewebp')) {
            $this->error('L\'extension GD avec le support WebP est requise.');

            return self::FAILURE;
        }

        $source = rtrim($this->option('path') ?: public_path('images/gallery'), '/\\');
        $target = $source.DIRECTORY_SEPARATOR.'thumbs';
        $width = max(100, (int) $this->option('width'));
        $quality = min(95, max(30, (int) $this->option('quality')));

        if (! is_dir($target) && ! mkdir($target, 0755, true) && ! is_dir($target)) {
            $this->error('Impossible de créer '.$target);

            return self::FAILURE;
        }

        $made = $skipped = $failed = 0;
        $before = $after = 0;

        foreach (glob($source.DIRECTORY_SEPARATOR.'*.{jpg,jpeg,png}', GLOB_BRACE) ?: [] as $file) {
            $thumb = $target.DIRECTORY_SEPARATOR.pathinfo($file, PATHINFO_FILENAME).'.webp';

            if (is_file($thumb) && ! $this->option('force')) {
                $skipped++;

                continue;
            }

            if (! $this->makeThumbnail($file, $thumb, $width, $quality)) {
                $this->warn('Illisible : '.basename($file));
                $failed++;

                continue;
            }

            $before += filesize($file);
            $after += filesize($thumb);
            $made++;
        }

        $this->info(sprintf('%d miniature(s) créée(s), %d déjà présente(s), %d en échec.', $made, $skipped, $failed));
        if ($made > 0) {
            $this->info(sprintf('Poids : %s Ko -> %s Ko.', number_format($before / 1024, 0, ',', ' '), number_format($after / 1024, 0, ',', ' ')));
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function makeThumbnail(string $file, string $thumb, int $width, int $quality): bool
    {
        $info = @getimagesize($file);
        if (! $info) {
            return false;
        }

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            default => false,
        };
        if (! $image) {
            return false;
        }

        // Phone photos carry their rotation in EXIF: apply it, or portrait shots end up sideways.
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($file)['Orientation'] ?? 1;
            $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            if ($angle !== 0 && ($rotated = imagerotate($image, $angle, 0))) {
                $image = $rotated;
            }
        }

        $w = imagesx($image);
        $h = imagesy($image);

        if ($w > $width) {
            $resized = imagescale($image, $width, (int) round($h * $width / $w));
            if ($resized) {
                $image = $resized;
            }
        }

        $ok = imagewebp($image, $thumb, $quality);
        imagedestroy($image);

        return $ok;
    }
}
