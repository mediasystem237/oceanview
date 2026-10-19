<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedDate;
use App\Models\BookingRequest;
use App\Models\Unit;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    private const ALLOWED_SPANS = [14, 30];

    public function index(Request $request, PricingService $pricing)
    {
        $span = in_array((int) $request->query('jours'), self::ALLOWED_SPANS, true) ? (int) $request->query('jours') : 14;

        try {
            $start = CarbonImmutable::parse($request->query('debut', 'today'))->startOfDay();
        } catch (\Throwable) {
            $start = CarbonImmutable::today();
        }

        $end = $start->addDays($span);
        $days = collect(CarbonPeriod::create($start, $end->subDay()))->map(fn ($day) => CarbonImmutable::instance($day));

        $units = Unit::orderBy('type')->orderBy('id')->get();

        $bookings = BookingRequest::whereIn('status', [...BookingRequest::OCCUPIED_STATUSES, BookingRequest::STATUS_PENDING])
            ->where('check_in', '<', $end->toDateString())
            ->where('check_out', '>', $start->toDateString())
            ->get()
            ->groupBy('unit_id');

        $blocks = BlockedDate::where('start_date', '<', $end->toDateString())
            ->where('end_date', '>', $start->toDateString())
            ->get()
            ->groupBy('unit_id');

        $periods = $pricing->periodsFor($start->toDateString(), $end->toDateString());

        $grid = $units->mapWithKeys(fn (Unit $unit) => [
            $unit->id => $days->map(function (CarbonImmutable $day) use ($unit, $bookings, $blocks, $pricing, $periods) {
                $cell = $this->cellFor($day, $bookings->get($unit->id, collect()), $blocks->get($unit->id, collect()));
                $cell['price'] = $cell['state'] === 'free' ? $pricing->nightPrice($unit, $day, $periods)[0] : null;

                return $cell;
            }),
        ]);

        return view('admin.availability.index', [
            'units' => $units,
            'days' => $days,
            'grid' => $grid,
            'start' => $start,
            'span' => $span,
        ]);
    }

    /**
     * A night is occupied when check_in <= day < check_out (the departure day is free again).
     * Confirmed bookings win over blocks, which win over pending requests.
     */
    private function cellFor(CarbonImmutable $day, $bookings, $blocks): array
    {
        $covers = fn ($from, $to) => $day->greaterThanOrEqualTo($from) && $day->lessThan($to);

        $confirmed = $bookings->first(fn ($b) => in_array($b->status, BookingRequest::OCCUPIED_STATUSES, true) && $covers($b->check_in, $b->check_out));
        if ($confirmed) {
            return ['state' => 'booked', 'label' => $confirmed->name, 'starts' => $day->isSameDay($confirmed->check_in)];
        }

        $block = $blocks->first(fn ($b) => $covers($b->start_date, $b->end_date));
        if ($block) {
            return ['state' => 'blocked', 'label' => $block->reason ?: 'Bloqué', 'starts' => $day->isSameDay($block->start_date)];
        }

        $pending = $bookings->first(fn ($b) => $b->status === BookingRequest::STATUS_PENDING && $covers($b->check_in, $b->check_out));
        if ($pending) {
            return ['state' => 'pending', 'label' => $pending->name.' (en attente)', 'starts' => $day->isSameDay($pending->check_in)];
        }

        return ['state' => 'free', 'label' => null, 'starts' => false];
    }
}
