<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function store(Request $request, BookingRequest $bookingRequest)
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in([Payment::TYPE_PAYMENT, Payment::TYPE_REFUND])],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:999999999'],
            'method' => ['required', Rule::in(array_keys(config('reservations.payment_methods')))],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['type'] === Payment::TYPE_REFUND && ! $request->user()->isManager()) {
            abort(403, 'Seul un gérant peut enregistrer un remboursement.');
        }

        // The booking row is locked so two simultaneous refunds cannot both pass the "not more than paid" check.
        $payment = DB::transaction(function () use ($validated, $bookingRequest, $request) {
            $locked = BookingRequest::whereKey($bookingRequest->id)->lockForUpdate()->firstOrFail();

            if ($validated['type'] === Payment::TYPE_REFUND && round((float) $validated['amount'], 2) > round($locked->amountPaid(), 2)) {
                return null;
            }

            return $locked->payments()->create([
                ...$validated,
                'received_by' => $request->user()->id,
            ]);
        });

        if (! $payment) {
            return back()->withInput()->with('error', 'Le remboursement dépasse le montant encaissé sur cette réservation.');
        }

        $label = $payment->isRefund() ? 'Remboursement' : 'Paiement';

        return back()->with('status', $label.' de '.number_format((float) $payment->amount, 0, ',', ' ').' FCFA enregistré ('.$payment->receiptNumber().').');
    }

    public function destroy(Request $request, BookingRequest $bookingRequest, Payment $payment)
    {
        abort_unless($payment->booking_request_id === $bookingRequest->id, 404);

        $payment->delete();

        $bookingRequest->statusChanges()->create([
            'from_status' => $bookingRequest->status,
            'to_status' => $bookingRequest->status,
            'user_id' => $request->user()->id,
            'note' => sprintf('Encaissement %s de %s FCFA supprimé', $payment->receiptNumber(), number_format((float) $payment->amount, 0, ',', ' ')),
        ]);

        return back()->with('status', 'Encaissement supprimé.');
    }

    public function receipt(BookingRequest $bookingRequest, Payment $payment)
    {
        abort_unless($payment->booking_request_id === $bookingRequest->id, 404);

        $bookingRequest->load(['unit', 'payments']);

        return Pdf::loadView('pdf.receipt', ['booking' => $bookingRequest, 'payment' => $payment])
            ->setPaper('a5')
            ->download($payment->receiptNumber().'.pdf');
    }
}
