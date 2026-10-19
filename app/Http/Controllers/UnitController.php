<?php

namespace App\Http\Controllers;

use App\Models\Unit;

class UnitController extends Controller
{
    public function index()
    {
        $units = Unit::with('photos')
            ->where('is_active', true)
            ->orderBy('type')
            ->get();

        return view('units.index', ['units' => $units]);
    }

    public function show(Unit $unit)
    {
        abort_unless($unit->is_active, 404);

        $unit->load('photos');

        return view('units.show', ['unit' => $unit]);
    }
}
