<?php

namespace App\Support;

/** URLs of the static gallery photos: the light WebP copy when `gallery:thumbnails` has been run, the original otherwise. */
final class Gallery
{
    /** @var array<string, true>|null */
    private static ?array $thumbs = null;

    public static function name(int $number): string
    {
        return 'gallery-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT);
    }

    public static function original(int $number): string
    {
        return asset('images/gallery/'.self::name($number).'.jpg');
    }

    public static function thumb(int $number): string
    {
        return self::hasThumb($number)
            ? asset('images/gallery/thumbs/'.self::name($number).'.webp')
            : self::original($number);
    }

    private static function hasThumb(int $number): bool
    {
        // One directory listing per request instead of a file check per photo.
        self::$thumbs ??= array_fill_keys(
            array_map(fn ($file) => basename($file, '.webp'), glob(public_path('images/gallery/thumbs/*.webp')) ?: []),
            true,
        );

        return isset(self::$thumbs[self::name($number)]);
    }

    /** Forget the cached listing (tests, long-lived workers). */
    public static function flush(): void
    {
        self::$thumbs = null;
    }
}
