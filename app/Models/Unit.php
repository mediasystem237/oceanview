<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Unit extends Model
{
    use HasFactory, HasTranslations;

    public const TYPE_APPARTEMENT = 'appartement';
    public const TYPE_CHAMBRE = 'chambre';

    public $translatable = ['name', 'description'];

    protected $fillable = [
        'type',
        'name',
        'description',
        'amenities',
        'capacity',
        'price_per_night',
        'weekend_price',
        'min_nights',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price_per_night' => 'decimal:2',
        'weekend_price' => 'decimal:2',
        'min_nights' => 'integer',
        'amenities' => 'array',
    ];

    public static function types(): array
    {
        return array_keys(config('amenities.types'));
    }

    public static function amenityKeys(): array
    {
        return collect(config('amenities.unit'))->flatMap(fn ($group) => array_keys($group['items']))->all();
    }

    public function typeLabel(?string $locale = null): string
    {
        return config('amenities.types.'.$this->type.'.'.($locale ?? app()->getLocale()))
            ?? config('amenities.types.'.$this->type.'.fr')
            ?? $this->type;
    }

    /**
     * Selected amenities grouped by catalog section, with labels in the current locale.
     *
     * @return array<string, array{label: string, items: array<int, string>}>
     */
    public function groupedAmenities(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $selected = $this->amenities ?? [];

        return collect(config('amenities.unit'))
            ->map(fn ($group) => [
                'label' => $group['label'][$locale] ?? $group['label']['fr'],
                'items' => collect($group['items'])
                    ->only($selected)
                    ->map(fn ($labels) => $labels[$locale] ?? $labels['fr'])
                    ->values()
                    ->all(),
            ])
            ->filter(fn ($group) => $group['items'] !== [])
            ->all();
    }

    /**
     * Short highlights for listing cards (rooms + bedding).
     */
    public function highlights(int $limit = 4, ?string $locale = null): array
    {
        $groups = $this->groupedAmenities($locale);

        return array_slice(array_merge($groups['rooms']['items'] ?? [], $groups['bedding']['items'] ?? []), 0, $limit);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(UnitPhoto::class)->orderBy('sort_order');
    }

    public function bookingRequests(): HasMany
    {
        return $this->hasMany(BookingRequest::class);
    }

    public function blockedDates(): HasMany
    {
        return $this->hasMany(BlockedDate::class);
    }

    public function isAvailable(string $checkIn, string $checkOut, ?int $exceptBookingRequestId = null): bool
    {
        $hasConfirmedBooking = $this->bookingRequests()
            ->whereIn('status', BookingRequest::BLOCKING_STATUSES)
            ->when($exceptBookingRequestId, fn ($query) => $query->whereKeyNot($exceptBookingRequestId))
            ->where('check_in', '<', $checkOut)
            ->where('check_out', '>', $checkIn)
            ->exists();

        if ($hasConfirmedBooking) {
            return false;
        }

        return ! $this->blockedDates()
            ->where('start_date', '<', $checkOut)
            ->where('end_date', '>', $checkIn)
            ->exists();
    }
}
