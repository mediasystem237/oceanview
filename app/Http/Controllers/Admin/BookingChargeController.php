<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingCharge;
use App\Models\BookingRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingChargeController extends Controller
{
    public function store(Request $request, BookingRequest $bookingRequest)
    {
        if (! in_array($bookingRequest->status, BookingRequest::OCCUPIED_STATUSES, true)) {
            return back()->with('error', 'Les extras ne peuvent être ajoutés qu\'à une réservation confirmée, en cours ou terminée.');
        }

        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(config('reservations.charge_categories')))],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:9999999'],
            'charged_on' => ['required', 'date', 'before_or_equal:today'],
        ], [], [
            'unit_price' => 'prix unitaire',
            'charged_on' => 'date',
        ]);

        $charge = $bookingRequest->charges()->create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', sprintf('Extra ajouté : %s (%s FCFA).', $charge->description, number_format((float) $charge->amount, 0, ',', ' ')));
    }

    public function destroy(Request $request, BookingRequest $bookingRequest, BookingCharge $charge)
    {
        abort_unless($charge->booking_request_id === $bookingRequest->id, 404);

        $charge->delete();

        $bookingRequest->statusChanges()->create([
            'from_status' => $bookingRequest->status,
            'to_status' => $bookingRequest->status,
            'user_id' => $request->user()->id,
            'note' => sprintf('Extra « %s » de %s FCFA supprimé', $charge->description, number_format((float) $charge->amount, 0, ',', ' ')),
        ]);

        return back()->with('status', 'Extra supprimé.');
    }
}
