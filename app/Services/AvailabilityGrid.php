<?php

namespace App\Services;

use App\Models\BlockedDate;
use App\Models\BookingRequest;
use App\Models\Unit;
use App\Support\NightOccupancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Builds the extranet availability grid: one continuous bar per stay, block or
 * pending request, plus the per-night totals. Positions are in "day columns":
 * a bar starts in the middle of its arrival column (afternoon check-in) and ends
 * in the middle of its departure column (morning check-out).
 */
class AvailabilityGrid
{
    public function __construct(private PricingService $pricing)
    {
    }

    /**
     * @return array{
     *     days: array<int, array{date: string, day: CarbonImmutable, weekend: bool, today: bool}>,
     *     rows: array<int, array{unit: Unit, lanes: int, bars: array<int, array>, nights: array<int, array{date: string, taken: bool, price: ?float}>}>,
     *     totals: array<int, array{free: int, pending: int}>,
     *     has_pending: bool
     * }
     */
    public function build(Collection $units, CarbonImmutable $start, int $span): array
    {
        $end = $start->addDays($span);
        $days = [];
        for ($day = $start; $day->lt($end); $day = $day->addDay()) {
            $days[] = ['date' => $day->toDateString(), 'day' => $day, 'weekend' => $day->isWeekend(), 'today' => $day->isToday()];
        }

        $bookings = BookingRequest::whereIn('status', [...BookingRequest::OCCUPIED_STATUSES, BookingRequest::STATUS_PENDING])
            ->whereIn('unit_id', $units->modelKeys())
            ->overlapping($start->toDateString(), $end->toDateString())
            ->orderBy('check_in')
            ->get()
            ->groupBy('unit_id');

        $blocks = BlockedDate::whereIn('unit_id', $units->modelKeys())
            ->where('start_date', '<', $end->toDateString())
            ->where('end_date', '>', $start->toDateString())
            ->orderBy('start_date')
            ->get()
            ->groupBy('unit_id');

        $periods = $this->pricing->periodsFor($start->toDateString(), $end->toDateString());

        $rows = [];
        foreach ($units as $unit) {
            $unitBookings = $bookings->get($unit->id, collect());
            $unitBlocks = $blocks->get($unit->id, collect());

            $nights = array_map(function (array $d) use ($unit, $unitBookings, $unitBlocks, $periods) {
                $taken = NightOccupancy::isTaken($d['day'], $unitBookings, $unitBlocks);

                return [
                    'date' => $d['date'],
                    'taken' => $taken,
                    'pending' => NightOccupancy::pendingCount($d['day'], $unitBookings),
                    'price' => $taken ? null : $this->pricing->nightPrice($unit, $d['day'], $periods)[0],
                ];
            }, $days);

            [$bars, $lanes] = $this->bars($unitBookings, $unitBlocks, $start, $span);

            $rows[] = ['unit' => $unit, 'lanes' => $lanes, 'bars' => $bars, 'nights' => $nights];
        }

        $totals = [];
        foreach (array_keys($days) as $i) {
            $totals[$i] = [
                'free' => collect($rows)->filter(fn ($row) => ! $row['nights'][$i]['taken'])->count(),
                'pending' => collect($rows)->sum(fn ($row) => $row['nights'][$i]['pending']),
            ];
        }

        return [
            'days' => $days,
            'rows' => $rows,
            'totals' => $totals,
            'has_pending' => collect($totals)->contains(fn ($t) => $t['pending'] > 0),
        ];
    }

    /** @return array{0: array<int, array>, 1: int} bars and number of lanes */
    private function bars(Collection $bookings, Collection $blocks, CarbonImmutable $start, int $span): array
    {
        $items = [];

        foreach ($bookings as $booking) {
            $pending = $booking->status === BookingRequest::STATUS_PENDING;
            $items[] = [
                'kind' => $pending ? 'pending' : 'booked',
                'id' => $booking->id,
                'label' => $pending ? $booking->name.' · en attente' : $booking->name,
                'name' => $booking->name,
                'from' => CarbonImmutable::instance($booking->check_in)->startOfDay(),
                'to' => CarbonImmutable::instance($booking->check_out)->startOfDay(),
                'phone' => $booking->phone,
                'source' => $booking->sourceLabel(),
                'status' => $booking->statusLabel(),
                'url' => route('admin.booking-requests.show', $booking),
            ];
        }

        foreach ($blocks as $block) {
            $items[] = [
                'kind' => 'blocked',
                'id' => $block->id,
                'label' => $block->reason ?: 'Bloqué',
                'name' => $block->reason ?: 'Dates bloquées',
                'from' => CarbonImmutable::instance($block->start_date)->startOfDay(),
                'to' => CarbonImmutable::instance($block->end_date)->startOfDay(),
                'phone' => null,
                'source' => null,
                'status' => 'Bloqué',
                'url' => route('admin.units.calendar', $block->unit_id),
            ];
        }

        // Sold nights and blocks claim the first lane; pending requests go wherever they fit.
        usort($items, fn ($a, $b) => [$a['kind'] === 'pending', $a['from']] <=> [$b['kind'] === 'pending', $b['from']]);

        $laneEnds = [];
        $bars = [];
        foreach ($items as $item) {
            $lane = 0;
            while (isset($laneEnds[$lane]) && $laneEnds[$lane]->gt($item['from'])) {
                $lane++;
            }
            $laneEnds[$lane] = $item['to'];

            $bars[] = [...$item, ...$this->position($item['from'], $item['to'], $start, $span), 'lane' => $lane];
        }

        return [$bars, max(1, count($laneEnds))];
    }

    /**
     * @return array{left: float, right: float, clipped_start: bool, clipped_end: bool, nights: int, dates: string}
     */
    public function position(CarbonImmutable $from, CarbonImmutable $to, CarbonImmutable $start, int $span): array
    {
        $arrival = (int) $start->diffInDays($from, false);
        $departure = (int) $start->diffInDays($to, false);
        $clippedStart = $arrival < 0;
        $clippedEnd = $departure >= $span;

        $format = fn (CarbonImmutable $d) => $d->locale('fr')->translatedFormat('j F');
        $nights = (int) $from->diffInDays($to);

        return [
            'left' => $clippedStart ? 0.0 : $arrival + 0.5,
            'right' => $clippedEnd ? (float) $span : $departure + 0.5,
            'clipped_start' => $clippedStart,
            'clipped_end' => $clippedEnd,
            'nights' => $nights,
            'dates' => 'du '.$format($from).' au '.$format($to),
        ];
    }
}
