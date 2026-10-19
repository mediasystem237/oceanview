<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Resizes uploaded photos with GD so a 6 MB phone picture becomes a ~300 KB JPEG,
 * and builds a small thumbnail for cards and lists.
 */
class ImageOptimizer
{
    public const MAX_WIDTH = 1920;

    public const THUMB_WIDTH = 640;

    public const QUALITY = 80;

    public function __construct(private string $disk = 'public')
    {
    }

    /**
     * Store an upload, optimized, under $directory.
     *
     * @return array{path: string, thumb_path: ?string}
     */
    public function store(UploadedFile $file, string $directory, bool $withThumb = true): array
    {
        $image = $this->load($file->getRealPath());

        // Format GD cannot read (HEIC...): keep the original rather than refuse it.
        if (! $image) {
            return ['path' => $file->store($directory, $this->disk), 'thumb_path' => null];
        }

        $base = $directory.'/'.Str::random(40);
        $path = $this->save($image, $base.'.jpg', self::MAX_WIDTH);
        $thumb = $withThumb ? $this->save($image, $base.'-thumb.jpg', self::THUMB_WIDTH) : null;

        return ['path' => $path, 'thumb_path' => $thumb];
    }

    /**
     * Re-encode a file already on the disk (photos uploaded before optimization existed).
     * The optimized version replaces the original only when it is clearly smaller.
     *
     * @return array{path: string, thumb_path: ?string, saved_bytes: int}|null  null when the file cannot be read
     */
    public function optimizeExisting(string $path, bool $withThumb = true): ?array
    {
        $storage = Storage::disk($this->disk);
        if (! $storage->exists($path)) {
            return null;
        }

        $image = $this->load($storage->path($path));
        if (! $image) {
            return null;
        }

        $originalSize = $storage->size($path);
        $base = preg_replace('/\.[^.\/]+$/', '', $path);
        $newPath = $this->save($image, $base.'-opt.jpg', self::MAX_WIDTH);
        $thumb = $withThumb ? $this->save($image, $base.'-thumb.jpg', self::THUMB_WIDTH) : null;

        // Below 10% the file is already optimized: keep it, so re-running the command changes nothing.
        $saved = $originalSize - $storage->size($newPath);
        if ($saved < $originalSize * 0.1) {
            $storage->delete($newPath);

            return ['path' => $path, 'thumb_path' => $thumb, 'saved_bytes' => 0];
        }

        $storage->delete($path);

        return ['path' => $newPath, 'thumb_path' => $thumb, 'saved_bytes' => $saved];
    }

    /** Delete a photo and its thumbnail. */
    public function delete(?string ...$paths): void
    {
        $paths = array_filter($paths);
        if ($paths) {
            Storage::disk($this->disk)->delete($paths);
        }
    }

    private function load(string $file): ?\GdImage
    {
        $contents = @file_get_contents($file);
        $image = $contents ? @imagecreatefromstring($contents) : false;
        if (! $image) {
            return null;
        }

        return $this->applyExifOrientation($image, $file);
    }

    /** Phone photos are often stored sideways with an EXIF rotation flag that GD ignores. */
    private function applyExifOrientation(\GdImage $image, string $file): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($file)['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if (! $rotated) {
            return $image;
        }

        return $rotated;
    }

    private function save(\GdImage $source, string $path, int $maxWidth): string
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $targetWidth = min($width, $maxWidth);
        $targetHeight = (int) round($height * $targetWidth / $width);

        // White background so transparent PNGs do not turn black in JPEG.
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imageinterlace($canvas, true);

        ob_start();
        imagejpeg($canvas, null, self::QUALITY);
        $data = ob_get_clean();

        Storage::disk($this->disk)->put($path, $data);

        return $path;
    }
}
