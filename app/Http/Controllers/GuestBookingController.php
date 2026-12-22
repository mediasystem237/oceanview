<?php

namespace App\Http\Controllers;

use App\Exceptions\ReservationException;
use App\Mail\GuestCancelledMail;
use App\Models\BookingRequest;
use App\Notifications\ExtranetNotification;
use App\Notifications\GuestCancelledNotification;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** "Manage my booking": guests find their reservation with reference + email. */
class GuestBookingController extends Controller
{
    public function lookupForm()
    {
        return view('guest-booking.lookup');
    }

    public function lookup(Request $request)
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $booking = BookingRequest::where('reference', strtoupper(trim($data['reference'])))
            ->whereRaw('lower(email) = ?', [mb_strtolower(trim($data['email']))])
            ->first();

        if (! $booking) {
            return back()->withInput()->withErrors([
                'reference' => __('Aucune réservation ne correspond à cette référence et cet email.'),
            ]);
        }

        return redirect()->to($booking->guestUrl());
    }

    public function show(string $reference)
    {
        $booking = BookingRequest::with(['unit.photos', 'payments'])->where('reference', $reference)->firstOrFail();

        return view('guest-booking.show', ['booking' => $booking]);
    }

    public function cancel(Request $request, string $reference, ReservationService $reservations)
    {
        $booking = BookingRequest::with('unit')->where('reference', $reference)->firstOrFail();

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:200'],
            'confirm' => ['accepted'],
        ], [
            'confirm.accepted' => __('Cochez la case pour confirmer l\'annulation.'),
        ]);

        if (! $booking->guestCanCancel()) {
            return redirect()->to($booking->guestUrl())->with('error', __('Cette réservation ne peut plus être annulée en ligne. Contactez-nous sur WhatsApp.'));
        }

        try {
            $reservations->transition($booking, BookingRequest::STATUS_CANCELLED, null, [
                'cancelled_by' => 'guest',
                'cancellation_reason' => 'Annulée en ligne par le client'.(filled($data['reason'] ?? null) ? ' : '.$data['reason'] : ''),
            ]);
        } catch (ReservationException $e) {
            return redirect()->to($booking->guestUrl())->with('error', __($e->getMessage()));
        }

        try {
            Mail::to(config('mail.admin_address'))->send(new GuestCancelledMail($booking->fresh(['unit', 'payments'])));
        } catch (\Throwable $e) {
            Log::warning('Guest cancellation email to manager failed', ['booking' => $booking->id, 'error' => $e->getMessage()]);
        }
        ExtranetNotification::dispatchToTeam(fn () => new GuestCancelledNotification($booking->fresh(['unit', 'payments'])));

        return redirect()->to($booking->guestUrl())->with('status', __('Votre réservation a été annulée. Un email de confirmation vous a été envoyé.'));
    }
}
