<?php

namespace App\Support;

/** Public texts edited from the dashboard, in the visitor's language, with a default for each. */
final class SiteText
{
    public const RICH = ['about_body'];

    /** @return list<string> */
    public static function fields(): array
    {
        return array_keys(config('site_texts'));
    }

    public static function get(string $field, ?string $locale = null): string
    {
        $texts = self::resolve($field, config('hotel.texts') ?? []);

        return $texts[$locale ?? app()->getLocale()] ?? $texts['fr'];
    }

    /**
     * Both languages of a field. Once the French text is customised, an empty English
     * version shows that French text, not the default English one that no longer matches.
     *
     * @param  array<string, array{fr?: ?string, en?: ?string}>  $stored
     * @return array{fr: string, en: string}
     */
    public static function resolve(string $field, array $stored): array
    {
        $custom = $stored[$field] ?? [];
        if (blank($custom['fr'] ?? null)) {
            return config('site_texts.'.$field);
        }

        return ['fr' => $custom['fr'], 'en' => filled($custom['en'] ?? null) ? $custom['en'] : $custom['fr']];
    }
}
