<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use App\Models\Unit;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();

        // Arrivals due today or earlier that nobody checked in yet (possible no-shows).
        $arrivalsToday = BookingRequest::with(['unit', 'payments'])
            ->where('status', BookingRequest::STATUS_CONFIRMED)
            ->where('check_in', '<=', $today)
            ->orderBy('check_in')
            ->get();

        // Guests in house who are due to leave today or are overdue.
        $departuresToday = BookingRequest::with(['unit', 'payments'])
            ->where('status', BookingRequest::STATUS_CHECKED_IN)
            ->where('check_out', '<=', $today)
            ->orderBy('check_out')
            ->get();

        $outstanding = BookingRequest::with('payments')
            ->whereIn('status', [BookingRequest::STATUS_CONFIRMED, BookingRequest::STATUS_CHECKED_IN, BookingRequest::STATUS_CHECKED_OUT])
            ->get()
            ->filter(fn (BookingRequest $b) => ($b->balance() ?? 0) > 0);

        return view('admin.dashboard', [
            'pendingCount' => BookingRequest::where('status', BookingRequest::STATUS_PENDING)->count(),
            'inHouseCount' => BookingRequest::where('status', BookingRequest::STATUS_CHECKED_IN)->count(),
            'unitsCount' => Unit::where('is_active', true)->count(),
            'arrivalsToday' => $arrivalsToday,
            'departuresToday' => $departuresToday,
            'outstandingTotal' => $outstanding->sum(fn ($b) => $b->balance()),
            'outstandingCount' => $outstanding->count(),
            'recentRequests' => BookingRequest::with(['unit', 'payments'])->latest()->limit(6)->get(),
            'upcomingArrivals' => BookingRequest::with('unit')
                ->where('status', BookingRequest::STATUS_CONFIRMED)
                ->whereBetween('check_in', [now()->addDay()->toDateString(), now()->addDays(7)->toDateString()])
                ->orderBy('check_in')
                ->get(),
        ]);
    }
}
