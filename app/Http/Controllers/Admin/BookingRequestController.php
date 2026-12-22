<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ReservationException;
use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use App\Models\Unit;
use App\Services\PricingService;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingRequestController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(config('reservations.statuses')))],
            'source' => ['nullable', Rule::in(array_keys(config('reservations.sources')))],
            'unit' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'payment' => ['nullable', Rule::in(['unpaid', 'partial', 'paid'])],
        ]);

        $bookingRequests = BookingRequest::with(['unit', 'payments', 'guest.bookingRequests'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['source'] ?? null, fn ($q, $source) => $q->where('source', $source))
            ->when($filters['unit'] ?? null, fn ($q, $unit) => $q->where('unit_id', $unit))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('check_out', '>', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('check_in', '<=', $to))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where(fn ($inner) => $inner
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('reference', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%"));
            })
            ->when($filters['payment'] ?? null, fn ($q, $payment) => $q->wherePaymentStatus($payment))
            ->latest()
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.booking-requests.index', [
            'bookingRequests' => $bookingRequests,
            'filters' => $filters,
            'status' => $filters['status'] ?? null,
            'units' => Unit::orderBy('type')->get(),
            'statusCounts' => BookingRequest::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.booking-requests.create', [
            'units' => Unit::orderBy('type')->get(),
            'booking' => new BookingRequest([
                'unit_id' => $request->query('unit'),
                'check_in' => $request->query('check_in'),
                'check_out' => $request->query('check_out'),
                'name' => $request->query('name'),
                'phone' => $request->query('phone'),
                'email' => $request->query('email'),
                'guests' => 1,
                'source' => 'phone',
                'status' => BookingRequest::STATUS_CONFIRMED,
            ]),
        ]);
    }

    public function store(Request $request, ReservationService $reservations)
    {
        $data = $this->validateReservation($request, creating: true);

        if (! $request->user()->isManager()) {
            unset($data['total_amount'], $data['discount_amount']);
        }

        try {
            $booking = $reservations->create($data, $request->user());
        } catch (ReservationException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $message = 'Réservation '.$booking->reference.' créée.';
        $quote = app(PricingService::class)->quote($booking->unit, $booking->check_in->toDateString(), $booking->check_out->toDateString());
        if (! $quote['meets_min_nights']) {
            $message .= ' Attention : la durée minimale pour ces dates est de '.$quote['min_nights'].' nuit(s).';
        }

        return redirect()->route('admin.booking-requests.show', $booking)->with('status', $message);
    }

    public function show(BookingRequest $bookingRequest)
    {
        $bookingRequest->load(['unit', 'payments.receiver', 'charges.author', 'notes.author', 'statusChanges.user', 'creator', 'guest.bookingRequests']);

        return view('admin.booking-requests.show', ['booking' => $bookingRequest]);
    }

    public function edit(BookingRequest $bookingRequest)
    {
        abort_unless($bookingRequest->isActive(), 403, 'Cette réservation est clôturée et ne peut plus être modifiée.');

        return view('admin.booking-requests.edit', [
            'booking' => $bookingRequest,
            'units' => Unit::orderBy('type')->get(),
        ]);
    }

    public function updateDetails(Request $request, BookingRequest $bookingRequest, ReservationService $reservations)
    {
        abort_unless($bookingRequest->isActive(), 403, 'Cette réservation est clôturée et ne peut plus être modifiée.');

        $data = $this->validateReservation($request, creating: false);

        if (! $request->user()->isManager()) {
            unset($data['total_amount'], $data['discount_amount']);
        }

        $datesChanged = $data['unit_id'] != $bookingRequest->unit_id
            || $data['check_in'] !== $bookingRequest->check_in->toDateString()
            || $data['check_out'] !== $bookingRequest->check_out->toDateString();

        $checkAvailability = $datesChanged && in_array($bookingRequest->status, BookingRequest::BLOCKING_STATUSES, true);

        // Re-price when the stay changes, unless the manager typed a different amount by hand.
        $amountUntouched = ! array_key_exists('total_amount', $data)
            || (float) $data['total_amount'] === (float) $bookingRequest->total_amount;
        if ($datesChanged && $amountUntouched) {
            $quote = app(PricingService::class)->quote(Unit::findOrFail($data['unit_id']), $data['check_in'], $data['check_out']);
            $data['total_amount'] = $quote['subtotal'];
            $data['discount_amount'] = $quote['discount'];
            $data['price_breakdown'] = $reservations->breakdownSnapshot($quote);
        }

        if (array_key_exists('discount_amount', $data) && $data['discount_amount'] === null) {
            unset($data['discount_amount']);
        }

        $saved = DB::transaction(function () use ($checkAvailability, $data, $bookingRequest, $request) {
            // The unit row is locked so the availability check and the write cannot interleave with another request.
            if ($checkAvailability) {
                $unit = Unit::whereKey($data['unit_id'])->lockForUpdate()->firstOrFail();
                if (! $unit->isAvailable($data['check_in'], $data['check_out'], $bookingRequest->id)) {
                    return false;
                }
            }

            $bookingRequest->update($data);

            $bookingRequest->statusChanges()->create([
                'from_status' => $bookingRequest->status,
                'to_status' => $bookingRequest->status,
                'user_id' => $request->user()->id,
                'note' => 'Réservation modifiée',
            ]);

            return true;
        });

        if (! $saved) {
            return back()->withInput()->with('error', 'Ces dates ne sont pas disponibles pour cet hébergement.');
        }

        return redirect()->route('admin.booking-requests.show', $bookingRequest)->with('status', 'Réservation mise à jour.');
    }

    public function update(Request $request, BookingRequest $bookingRequest, ReservationService $reservations)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(config('reservations.statuses')))],
            'note' => ['nullable', 'string', 'max:500'],
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
            'cancelled_by' => ['nullable', Rule::in(array_keys(config('reservations.cancelled_by')))],
            'guest_nationality' => ['nullable', 'string', 'max:100'],
            'guest_id_type' => ['nullable', Rule::in(array_keys(config('reservations.id_types')))],
            'guest_id_number' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validated['status'] === BookingRequest::STATUS_CHECKED_IN && $bookingRequest->canTransitionTo(BookingRequest::STATUS_CHECKED_IN)) {
            $identity = array_filter(
                collect($validated)->only(['guest_nationality', 'guest_id_type', 'guest_id_number'])->all(),
                fn ($value) => filled($value),
            );
            if ($identity) {
                $bookingRequest->update($identity);
            }
        }

        try {
            $reservations->transition($bookingRequest, $validated['status'], $request->user(), $validated);
        } catch (ReservationException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Réservation '.$bookingRequest->reference.' : '.$bookingRequest->statusLabel().'.');
    }

    private function validateReservation(Request $request, bool $creating): array
    {
        $rules = [
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1', 'max:20'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'guest_nationality' => ['nullable', 'string', 'max:100'],
            'guest_id_type' => ['nullable', Rule::in(array_keys(config('reservations.id_types')))],
            'guest_id_number' => ['nullable', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:2000'],
            'source' => ['required', Rule::in(array_keys(config('reservations.sources')))],
            'total_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
            'discount_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
            'deposit_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999'],
        ];

        if ($creating) {
            $rules['status'] = ['required', Rule::in([BookingRequest::STATUS_PENDING, BookingRequest::STATUS_CONFIRMED])];
        }

        $data = $request->validate($rules);
        $data['email'] ??= '';

        return $data;
    }
}
