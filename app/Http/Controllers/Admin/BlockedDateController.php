<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedDate;
use App\Models\BookingRequest;
use App\Models\Unit;
use Illuminate\Http\Request;

class BlockedDateController extends Controller
{
    public function index(Unit $unit)
    {
        return view('admin.units.calendar', [
            'unit' => $unit,
            'blockedDates' => $unit->blockedDates()->orderBy('start_date')->get(),
            'confirmedBookings' => $unit->bookingRequests()
                ->where('status', BookingRequest::STATUS_CONFIRMED)
                ->orderBy('check_in')
                ->get(),
        ]);
    }

    public function store(Request $request, Unit $unit)
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $unit->blockedDates()->create($validated);

        return back()->with('status', 'Période bloquée ajoutée.');
    }

    public function destroy(Unit $unit, BlockedDate $blockedDate)
    {
        abort_unless($blockedDate->unit_id === $unit->id, 404);

        $blockedDate->delete();

        return back()->with('status', 'Blocage supprimé.');
    }
}
