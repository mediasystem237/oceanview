<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A pricing season. start_date and end_date are the first and last NIGHT
 * the rule applies to (both inclusive).
 */
class RatePeriod extends Model
{
    use HasFactory;

    public const MODE_PERCENT = 'percent';
    public const MODE_FIXED = 'fixed';

    protected $fillable = [
        'name',
        'unit_id',
        'start_date',
        'end_date',
        'mode',
        'value',
        'min_nights',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'value' => 'decimal:2',
        'min_nights' => 'integer',
        'is_active' => 'boolean',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Periods touching the nights [from, to). */
    public function scopeOverlapping(Builder $query, string $from, string $to): Builder
    {
        return $query->where('start_date', '<', $to)->where('end_date', '>=', $from);
    }

    public function covers(CarbonInterface $night): bool
    {
        return $night->betweenIncluded($this->start_date->copy()->startOfDay(), $this->end_date->copy()->startOfDay());
    }

    public function appliesTo(Unit $unit): bool
    {
        return $this->unit_id === null || $this->unit_id === $unit->id;
    }

    /** Price of one night under this rule, given the price it would otherwise have. */
    public function apply(?float $basePrice): ?float
    {
        if ($this->mode === self::MODE_FIXED) {
            return (float) $this->value;
        }

        return $basePrice === null ? null : round($basePrice * (1 + (float) $this->value / 100));
    }

    public function ruleLabel(): string
    {
        if ($this->mode === self::MODE_FIXED) {
            return number_format((float) $this->value, 0, ',', ' ').' FCFA / nuit';
        }

        $value = (float) $this->value;

        return ($value >= 0 ? '+' : '').rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',').' %';
    }
}
