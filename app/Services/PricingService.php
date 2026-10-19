<?php

namespace App\Services;

use App\Models\HotelSetting;
use App\Models\RatePeriod;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Computes the price of a stay night by night.
 *
 * For each night: base price → weekend price (Friday and Saturday nights) →
 * the most specific active season (a rule for this unit wins over a rule for
 * all units; among equals, the most recently created wins). A "fixed" season
 * replaces the price, a "percent" season adjusts it. A long-stay discount is
 * then applied to the whole stay.
 */
class PricingService
{
    /** Nights that count as weekend: Friday and Saturday. */
    private const WEEKEND_NIGHTS = [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY];

    /**
     * @return array{
     *     nights: array<int, array{date: string, price: ?float, label: string}>,
     *     night_count: int,
     *     breakdown: array<int, array{label: string, nights: int, price: ?float, amount: ?float}>,
     *     subtotal: ?float,
     *     discount: float,
     *     discount_rule: ?array{nights: int, percent: int},
     *     discount_label: ?string,
     *     total: ?float,
     *     min_nights: int,
     *     meets_min_nights: bool,
     *     priced: bool
     * }
     */
    public function quote(Unit $unit, string $checkIn, string $checkOut, ?Collection $periods = null): array
    {
        $from = CarbonImmutable::parse($checkIn)->startOfDay();
        $to = CarbonImmutable::parse($checkOut)->startOfDay();
        $periods ??= $this->periodsFor($from->toDateString(), $to->toDateString());

        $nights = [];
        for ($night = $from; $night->lt($to); $night = $night->addDay()) {
            [$price, $label] = $this->nightPrice($unit, $night, $periods);
            $nights[] = ['date' => $night->toDateString(), 'price' => $price, 'label' => $label];
        }

        $count = count($nights);
        $priced = $count > 0 && collect($nights)->every(fn ($n) => $n['price'] !== null);
        $subtotal = $priced ? (float) collect($nights)->sum('price') : null;

        [$discount, $discountRule] = $subtotal ? $this->longStayDiscount($subtotal, $count) : [0.0, null];

        $minNights = max(
            (int) ($unit->min_nights ?: 1),
            (int) $periods->filter(fn (RatePeriod $p) => $p->appliesTo($unit) && $p->min_nights
                && collect($nights)->contains(fn ($n) => $p->covers(CarbonImmutable::parse($n['date']))))
                ->max('min_nights'),
        );

        return [
            'nights' => $nights,
            'night_count' => $count,
            'breakdown' => $this->breakdown($nights),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'discount_rule' => $discountRule,
            'discount_label' => self::discountLabel($discountRule),
            'total' => $subtotal === null ? null : $subtotal - $discount,
            'min_nights' => $minNights,
            'meets_min_nights' => $count >= $minNights,
            'priced' => $priced,
        ];
    }

    /**
     * Price of a single night.
     *
     * @return array{0: ?float, 1: string} [price, label]
     */
    public function nightPrice(Unit $unit, CarbonInterface $night, Collection $periods): array
    {
        $isWeekend = in_array($night->dayOfWeek, self::WEEKEND_NIGHTS, true) && $unit->weekend_price !== null;

        $price = $isWeekend ? (float) $unit->weekend_price : ($unit->price_per_night !== null ? (float) $unit->price_per_night : null);
        $label = $isWeekend ? 'Week-end' : 'Tarif standard';

        $season = $periods
            ->filter(fn (RatePeriod $p) => $p->is_active && $p->appliesTo($unit) && $p->covers($night))
            ->sortByDesc(fn (RatePeriod $p) => [$p->unit_id !== null ? 1 : 0, $p->id])
            ->first();

        if ($season) {
            $price = $season->apply($price);
            $label = $season->name;
        }

        return [$price, $label];
    }

    /** Active seasons touching the nights [from, to), loaded once per request. */
    public function periodsFor(string $from, string $to): Collection
    {
        return RatePeriod::active()->overlapping($from, $to)->get();
    }

    public static function discountLabel(?array $rule): ?string
    {
        return $rule ? __('Remise long séjour (:nights nuits et plus, -:percent %)', $rule) : null;
    }

    /** @return array{0: float, 1: ?array{nights: int, percent: int}} */
    private function longStayDiscount(float $subtotal, int $nights): array
    {
        $settings = HotelSetting::query()->first();
        if (! $settings) {
            return [0.0, null];
        }

        $tiers = [
            [(int) $settings->monthly_stay_nights, (int) $settings->monthly_stay_discount],
            [(int) $settings->long_stay_nights, (int) $settings->long_stay_discount],
        ];

        foreach ($tiers as [$threshold, $percent]) {
            if ($threshold > 0 && $percent > 0 && $nights >= $threshold) {
                return [round($subtotal * $percent / 100), ['nights' => $threshold, 'percent' => $percent]];
            }
        }

        return [0.0, null];
    }

    /**
     * Groups nights with the same rate for display: "3 nuits Haute saison × 30 000".
     *
     * @return array<int, array{label: string, nights: int, price: ?float, amount: ?float}>
     */
    private function breakdown(array $nights): array
    {
        $lines = [];
        foreach ($nights as $night) {
            $key = $night['label'].'|'.$night['price'];
            if (! isset($lines[$key])) {
                $lines[$key] = ['label' => $night['label'], 'nights' => 0, 'price' => $night['price'], 'amount' => 0.0];
            }
            $lines[$key]['nights']++;
            $lines[$key]['amount'] = $night['price'] === null ? null : $lines[$key]['amount'] + $night['price'];
        }

        return array_values($lines);
    }
}
