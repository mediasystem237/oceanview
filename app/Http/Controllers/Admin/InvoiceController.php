<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use App\Services\PricingService;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Stay invoice: a proforma until departure, the final invoice once the guest has checked out.
 */
class InvoiceController extends Controller
{
    public function show(BookingRequest $bookingRequest)
    {
        abort_unless(in_array($bookingRequest->status, BookingRequest::OCCUPIED_STATUSES, true), 403, 'Une facture n\'est disponible que pour une réservation confirmée, en cours ou terminée.');
        abort_if($bookingRequest->accommodationDue() === null, 403, 'Renseignez d\'abord le montant du séjour.');

        $bookingRequest->load(['unit', 'payments', 'charges']);
        $final = $bookingRequest->status === BookingRequest::STATUS_CHECKED_OUT;
        $number = ($final ? 'FA-' : 'PF-').substr($bookingRequest->reference, 3);

        return Pdf::loadView('pdf.invoice', [
            'booking' => $bookingRequest,
            'final' => $final,
            'number' => $number,
            'accommodationLines' => $this->accommodationLines($bookingRequest),
            'discountLabel' => PricingService::discountLabel($bookingRequest->price_breakdown['discount_rule'] ?? null) ?? 'Remise',
        ])->setPaper('a4')->download($number.'.pdf');
    }

    /**
     * The price snapshot taken at booking (one line per rate), unless the amount was
     * changed by hand since: then a single line for the whole stay.
     *
     * @return array<int, array{label: string, quantity: int, price: ?float, amount: float}>
     */
    private function accommodationLines(BookingRequest $booking): array
    {
        $nights = $booking->nights();
        $lines = $booking->price_breakdown['lines'] ?? [];
        $snapshotTotal = array_sum(array_column($lines, 'amount'));

        if ($lines && abs($snapshotTotal - (float) $booking->total_amount) < 1) {
            return array_map(fn (array $line) => [
                'label' => 'Hébergement — '.$line['label'],
                'quantity' => (int) $line['nights'],
                'price' => (float) $line['price'],
                'amount' => (float) $line['amount'],
            ], $lines);
        }

        return [[
            'label' => 'Hébergement',
            'quantity' => $nights,
            'price' => $nights > 0 ? round((float) $booking->total_amount / $nights) : null,
            'amount' => (float) $booking->total_amount,
        ]];
    }
}
