<?php

namespace App\Support;

/**
 * Images managed from the dashboard come from two places: files shipped with the site
 * (public/images/..., under version control) and uploads (public storage disk).
 */
final class PublicImage
{
    public static function isBundled(?string $path): bool
    {
        return str_starts_with((string) $path, 'images/');
    }

    public static function url(string $path): string
    {
        return asset(self::isBundled($path) ? $path : 'storage/'.$path);
    }

    /** Uploaded files only: a bundled one may be used elsewhere and would come back at the next deployment. */
    public static function deletable(?string ...$paths): array
    {
        return array_values(array_filter($paths, fn ($path) => $path && ! self::isBundled($path)));
    }
}
