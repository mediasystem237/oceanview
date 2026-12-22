<?php

namespace App\Http\Controllers;

use App\Exceptions\ReservationException;
use App\Http\Requests\StoreBookingRequestRequest;
use App\Mail\BookingReceivedMail;
use App\Mail\NewBookingRequestMail;
use App\Models\BookingRequest;
use App\Models\Unit;
use App\Notifications\ExtranetNotification;
use App\Notifications\NewBookingRequestNotification;
use App\Services\AvailabilitySearch;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BookingRequestController extends Controller
{
    public function create(Request $request, Unit $unit, AvailabilitySearch $search)
    {
        abort_unless($unit->is_active, 404);

        return view('booking-requests.create', [
            'unit' => $unit,
            'criteria' => $search->criteriaFrom($request),
        ]);
    }

    public function store(StoreBookingRequestRequest $request, ReservationService $reservations)
    {
        try {
            $bookingRequest = $reservations->create([
                ...$request->safe()->except(['website', 'accept_policies']),
                'locale' => app()->getLocale(),
            ]);
        } catch (ReservationException $e) {
            return back()->withInput()->withErrors(['check_in' => __($e->getMessage())]);
        }

        // The request is saved: a mail failure must never lose it or show an error page.
        $this->sendQuietly(config('mail.admin_address'), new NewBookingRequestMail($bookingRequest), $bookingRequest);
        $this->sendQuietly($bookingRequest->email, new BookingReceivedMail($bookingRequest), $bookingRequest);
        ExtranetNotification::dispatchToTeam(fn () => new NewBookingRequestNotification($bookingRequest->load('unit', 'guest.bookingRequests')));

        return redirect()
            ->route('booking-requests.thank-you')
            ->with('bookingReference', $bookingRequest->reference)
            ->with('bookingUrl', $bookingRequest->guestUrl());
    }

    public function thankYou()
    {
        return view('booking-requests.thank-you');
    }

    private function sendQuietly(?string $to, Mailable $mail, BookingRequest $booking): void
    {
        if (blank($to)) {
            return;
        }

        try {
            Mail::to($to)->send($mail);
        } catch (\Throwable $e) {
            Log::error('Booking email failed', ['booking' => $booking->reference, 'mail' => $mail::class, 'error' => $e->getMessage()]);
        }
    }
}
