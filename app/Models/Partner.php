<?php

namespace App\Models;

use App\Support\PublicImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $fillable = ['name', 'logo_path', 'url', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? PublicImage::url($this->logo_path) : null;
    }
}
