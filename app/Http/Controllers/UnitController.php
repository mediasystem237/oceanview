<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Services\AvailabilitySearch;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index(Request $request, AvailabilitySearch $search)
    {
        $criteria = $search->criteriaFrom($request);

        $units = Unit::with('photos')
            ->where('is_active', true)
            ->orderBy('type')
            ->orderBy('id')
            ->get();

        return view('units.index', [
            'criteria' => $criteria,
            'results' => $search->search($units, $criteria),
            'searchQuery' => array_filter([
                'arrivee' => $criteria['check_in'],
                'depart' => $criteria['check_out'],
                'personnes' => $criteria['guests'],
            ]),
        ]);
    }

    public function show(Request $request, Unit $unit, AvailabilitySearch $search)
    {
        abort_unless($unit->is_active, 404);

        $unit->load('photos');
        $criteria = $search->criteriaFrom($request);

        return view('units.show', [
            'unit' => $unit,
            'criteria' => $criteria,
        ]);
    }

    public function availability(Request $request, Unit $unit, AvailabilitySearch $search): JsonResponse
    {
        abort_unless($unit->is_active, 404);

        try {
            $from = CarbonImmutable::parse($request->query('debut', today()->toDateString()));
            $to = CarbonImmutable::parse($request->query('fin', today()->addMonths(2)->toDateString()));
        } catch (\Throwable) {
            $from = CarbonImmutable::today();
            $to = $from->addMonths(2);
        }

        if ($from->lt(today())) {
            $from = CarbonImmutable::today();
        }
        if ($to->lte($from)) {
            $to = $from->addMonth();
        }

        return response()->json([
            'days' => $search->calendar($unit, $from->toDateString(), $to->toDateString()),
            'min_nights' => $unit->min_nights,
        ]);
    }
}
