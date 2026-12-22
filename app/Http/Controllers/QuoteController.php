<?php

namespace App\Http\Controllers;

use App\Models\BookingRequest;
use App\Models\Unit;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Live price of a stay, used by the booking form, the search and the extranet. */
class QuoteController extends Controller
{
    public function __invoke(Request $request, PricingService $pricing): JsonResponse
    {
        $data = $request->validate([
            'unit' => ['required', 'integer', 'exists:units,id'],
            'arrivee' => ['required', 'date'],
            'depart' => ['required', 'date', 'after:arrivee'],
        ]);

        $unit = Unit::findOrFail($data['unit']);
        abort_unless($unit->is_active || $request->user(), 404);

        // Keep the computation bounded.
        if (now()->parse($data['arrivee'])->diffInDays(now()->parse($data['depart'])) > 90) {
            return response()->json(['message' => __('Séjour trop long pour une estimation en ligne.')], 422);
        }

        $quote = $pricing->quote($unit, $data['arrivee'], $data['depart']);
        $deposit = BookingRequest::suggestedDeposit($quote['total']);
        $money = fn ($value) => $value === null ? null : number_format((float) $value, 0, ',', ' ').' FCFA';

        return response()->json([
            'available' => $unit->isAvailable($data['arrivee'], $data['depart'], $request->user() ? ($request->integer('except') ?: null) : null),
            'nights' => $quote['night_count'],
            'priced' => $quote['priced'],
            'lines' => collect($quote['breakdown'])->map(fn ($line) => [
                'label' => __($line['label']),
                'nights' => $line['nights'],
                'price' => $money($line['price']),
                'amount' => $money($line['amount']),
            ]),
            'subtotal' => $money($quote['subtotal']),
            'discount' => $quote['discount'] > 0 ? $money($quote['discount']) : null,
            'discount_label' => $quote['discount_label'],
            'total' => $money($quote['total']),
            'total_raw' => $quote['total'],
            'subtotal_raw' => $quote['subtotal'],
            'discount_raw' => $quote['discount'],
            'deposit' => $money($deposit),
            // Equivalent in the visitor's display currency (null when FCFA is selected).
            'total_alt' => \App\Support\Currency::secondary($quote['total']),
            'currency_note' => \App\Support\Currency::note(),
            'min_nights' => $quote['min_nights'],
            'meets_min_nights' => $quote['meets_min_nights'],
        ]);
    }
}
