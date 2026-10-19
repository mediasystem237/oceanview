<?php

namespace App\Services;

use App\Models\Unit;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Public search: which active units can host `guests` people for the stay,
 * and at what price. Units that cannot are returned separately with the reason.
 */
class AvailabilitySearch
{
    public const REASON_CAPACITY = 'capacity';
    public const REASON_BOOKED = 'booked';
    public const REASON_MIN_NIGHTS = 'min_nights';

    public function __construct(private PricingService $pricing)
    {
    }

    /**
     * Reads ?arrivee=&depart=&personnes= leniently: invalid values are ignored
     * rather than turned into errors, so a shared link never breaks the page.
     *
     * @return array{check_in: ?string, check_out: ?string, guests: ?int}
     */
    public function criteriaFrom(Request $request): array
    {
        $guests = filter_var($request->query('personnes'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]) ?: null;

        try {
            $checkIn = $request->filled('arrivee') ? CarbonImmutable::parse($request->query('arrivee'))->startOfDay() : null;
            $checkOut = $request->filled('depart') ? CarbonImmutable::parse($request->query('depart'))->startOfDay() : null;
        } catch (\Throwable) {
            $checkIn = $checkOut = null;
        }

        $valid = $checkIn && $checkOut
            && $checkIn->gte(today())
            && $checkOut->gt($checkIn)
            && $checkIn->diffInDays($checkOut) <= 90;

        return [
            'check_in' => $valid ? $checkIn->toDateString() : null,
            'check_out' => $valid ? $checkOut->toDateString() : null,
            'guests' => $guests,
        ];
    }

    /**
     * @return array{available: Collection, unavailable: Collection}
     *   each item: ['unit' => Unit, 'quote' => ?array, 'reason' => ?string]
     */
    public function search(Collection $units, array $criteria): array
    {
        if (! $criteria['check_in']) {
            $results = $units->map(fn (Unit $unit) => [
                'unit' => $unit,
                'quote' => null,
                'reason' => $criteria['guests'] && $unit->capacity < $criteria['guests'] ? self::REASON_CAPACITY : null,
            ]);

            return [
                'available' => $results->whereNull('reason')->values(),
                'unavailable' => $results->whereNotNull('reason')->values(),
            ];
        }

        $periods = $this->pricing->periodsFor($criteria['check_in'], $criteria['check_out']);

        $results = $units->map(function (Unit $unit) use ($criteria, $periods) {
            $quote = $this->pricing->quote($unit, $criteria['check_in'], $criteria['check_out'], $periods);

            $reason = match (true) {
                $criteria['guests'] && $unit->capacity < $criteria['guests'] => self::REASON_CAPACITY,
                ! $unit->isAvailable($criteria['check_in'], $criteria['check_out']) => self::REASON_BOOKED,
                ! $quote['meets_min_nights'] => self::REASON_MIN_NIGHTS,
                default => null,
            };

            return ['unit' => $unit, 'quote' => $quote, 'reason' => $reason];
        });

        return [
            'available' => $results->whereNull('reason')->sortBy(fn ($item) => $item['quote']['total'] ?? PHP_INT_MAX)->values(),
            'unavailable' => $results->whereNotNull('reason')->values(),
        ];
    }

    /**
     * Night-by-night availability and price of one unit, for the calendar.
     *
     * @return array<string, array{free: bool, price: ?int}>
     */
    public function calendar(Unit $unit, string $from, string $to): array
    {
        $start = CarbonImmutable::parse($from)->startOfDay();
        $end = CarbonImmutable::parse($to)->startOfDay();
        if ($start->diffInDays($end) > 92) {
            $end = $start->addDays(92);
        }

        $taken = $unit->bookingRequests()
            ->whereIn('status', \App\Models\BookingRequest::BLOCKING_STATUSES)
            ->where('check_in', '<', $end->toDateString())
            ->where('check_out', '>', $start->toDateString())
            ->get(['check_in', 'check_out']);
        $blocked = $unit->blockedDates()
            ->where('start_date', '<', $end->toDateString())
            ->where('end_date', '>', $start->toDateString())
            ->get(['start_date', 'end_date']);
        $periods = $this->pricing->periodsFor($start->toDateString(), $end->toDateString());

        $days = [];
        for ($day = $start; $day->lt($end); $day = $day->addDay()) {
            $isTaken = $taken->contains(fn ($b) => $day->gte($b->check_in) && $day->lt($b->check_out))
                || $blocked->contains(fn ($b) => $day->gte($b->start_date) && $day->lt($b->end_date));

            $price = $isTaken ? null : $this->pricing->nightPrice($unit, $day, $periods)[0];

            $days[$day->toDateString()] = ['free' => ! $isTaken, 'price' => $price === null ? null : (int) $price];
        }

        return $days;
    }
}
