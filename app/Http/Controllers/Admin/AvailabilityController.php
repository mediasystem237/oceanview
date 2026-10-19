<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Services\AvailabilityGrid;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    private const ALLOWED_SPANS = [14, 30];

    public function index(Request $request, AvailabilityGrid $grid)
    {
        $span = in_array((int) $request->query('jours'), self::ALLOWED_SPANS, true) ? (int) $request->query('jours') : 14;

        try {
            $start = CarbonImmutable::parse($request->query('debut', 'today'))->startOfDay();
        } catch (\Throwable) {
            $start = CarbonImmutable::today();
        }

        $units = Unit::orderBy('type')->orderBy('id')->get();

        return view('admin.availability.index', [
            'units' => $units,
            'grid' => $grid->build($units, $start, $span),
            'start' => $start,
            'span' => $span,
        ]);
    }
}
