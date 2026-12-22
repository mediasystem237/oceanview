<?php

namespace App\Models;

use App\Support\Gallery;
use App\Support\PublicImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class GalleryPhoto extends Model
{
    protected $fillable = ['path', 'thumb_path', 'category', 'caption', 'caption_en', 'sort_order'];

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    public function isVideo(): bool
    {
        return (bool) preg_match('/\.(mp4|webm)$/i', $this->path);
    }

    public function url(): string
    {
        return PublicImage::url($this->path);
    }

    public function thumbUrl(): string
    {
        if ($this->thumb_path) {
            return PublicImage::url($this->thumb_path);
        }

        return preg_match('#^images/gallery/gallery-(\d+)\.jpg$#', $this->path, $match)
            ? Gallery::thumb((int) $match[1])
            : $this->url();
    }

    public function localizedCaption(): ?string
    {
        return app()->getLocale() === 'en' && filled($this->caption_en) ? $this->caption_en : $this->caption;
    }

    /** Categories in display order, labelled in the current language. */
    public static function categories(): array
    {
        $locale = app()->getLocale();

        return array_map(fn ($label) => $label[$locale] ?? $label['fr'], config('hotel.gallery_categories'));
    }
}
