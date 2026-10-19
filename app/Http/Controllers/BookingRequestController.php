<?php

namespace App\Http\Controllers;

use App\Exceptions\ReservationException;
use App\Http\Requests\StoreBookingRequestRequest;
use App\Mail\NewBookingRequestMail;
use App\Models\Unit;
use App\Services\ReservationService;
use Illuminate\Support\Facades\Mail;

class BookingRequestController extends Controller
{
    public function create(Unit $unit)
    {
        abort_unless($unit->is_active, 404);

        return view('booking-requests.create', ['unit' => $unit]);
    }

    public function store(StoreBookingRequestRequest $request, ReservationService $reservations)
    {
        try {
            $bookingRequest = $reservations->create($request->safe()->except(['website', 'accept_policies']));
        } catch (ReservationException $e) {
            return back()->withInput()->withErrors(['check_in' => __($e->getMessage())]);
        }

        Mail::to(config('mail.admin_address'))->send(new NewBookingRequestMail($bookingRequest));

        return redirect()
            ->route('booking-requests.thank-you')
            ->with('bookingReference', $bookingRequest->reference);
    }

    public function thankYou()
    {
        return view('booking-requests.thank-you');
    }
}
