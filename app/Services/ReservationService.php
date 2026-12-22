<?php

namespace App\Services;

use App\Exceptions\ReservationException;
use App\Mail\BookingStatusMail;
use App\Models\BookingRequest;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ReservationService
{
    public function __construct(private PricingService $pricing)
    {
    }

    /** Stored on the reservation so the invoice shows how the price was built, even if rates change later. */
    public function breakdownSnapshot(array $quote): ?array
    {
        if (! $quote['priced']) {
            return null;
        }

        return [
            'lines' => $quote['breakdown'],
            'discount_rule' => $quote['discount_rule'],
        ];
    }

    /** Statuses the guest is told about by email. */
    private const NOTIFIED_STATUSES = [
        BookingRequest::STATUS_CONFIRMED,
        BookingRequest::STATUS_REFUSED,
        BookingRequest::STATUS_CANCELLED,
    ];

    /**
     * Create a reservation (website request or staff entry) with a price snapshot
     * and its first history entry.
     */
    public function create(array $data, ?User $by = null): BookingRequest
    {
        $unit = Unit::findOrFail($data['unit_id']);
        $status = $data['status'] ?? BookingRequest::STATUS_PENDING;
        $blocking = in_array($status, BookingRequest::BLOCKING_STATUSES, true);

        $quote = $this->pricing->quote($unit, $data['check_in'], $data['check_out']);

        $manualTotal = isset($data['total_amount']) && $data['total_amount'] !== null;
        $total = $manualTotal ? (float) $data['total_amount'] : $quote['subtotal'];
        $discount = ($data['discount_amount'] ?? null) !== null
            ? (float) $data['discount_amount']
            : ($manualTotal ? 0.0 : $quote['discount']);
        $due = $total === null ? null : max(0, $total - $discount);

        return DB::transaction(function () use ($data, $by, $status, $blocking, $unit, $total, $discount, $due, $quote, $manualTotal) {
            // Serialise concurrent requests on the same unit: the check and the insert must not interleave.
            if ($blocking) {
                $this->lockUnit($unit->id);
                if (! $unit->isAvailable($data['check_in'], $data['check_out'])) {
                    throw new ReservationException('Ces dates ne sont plus disponibles pour cet hébergement.');
                }
            }

            $booking = BookingRequest::create([
                ...$data,
                'status' => $status,
                'source' => $data['source'] ?? BookingRequest::SOURCE_WEBSITE,
                'total_amount' => $total,
                'discount_amount' => $discount,
                'deposit_amount' => $data['deposit_amount'] ?? BookingRequest::suggestedDeposit($due),
                'price_breakdown' => $manualTotal ? null : $this->breakdownSnapshot($quote),
                'confirmed_at' => $status === BookingRequest::STATUS_CONFIRMED ? now() : null,
                'created_by' => $by?->id,
            ]);

            $booking->statusChanges()->create([
                'from_status' => null,
                'to_status' => $status,
                'user_id' => $by?->id,
                'note' => $by ? 'Saisie par '.$by->name.' ('.$booking->sourceLabel().')' : 'Demande reçue via le site',
            ]);

            return $booking;
        });
    }

    /**
     * Move a reservation to another status, enforcing the hotel workflow.
     *
     * @param  array{note?: ?string, cancellation_reason?: ?string, cancelled_by?: ?string}  $context
     */
    public function transition(BookingRequest $booking, string $to, ?User $by, array $context = []): BookingRequest
    {
        DB::transaction(function () use ($booking, $to, $by, $context) {
            $this->applyTransition($booking, $to, $by, $context);
        });

        if (in_array($to, self::NOTIFIED_STATUSES, true) && filled($booking->email)) {
            $this->sendStatusMail($booking);
        }

        return $booking;
    }

    /** Runs inside a transaction: unit then booking are locked (always in that order) and re-read, so a double click or a concurrent confirmation sees the real state. */
    private function applyTransition(BookingRequest $booking, string $to, ?User $by, array $context): void
    {
        $unitId = $booking->unit_id;
        $this->lockUnit($unitId);
        BookingRequest::whereKey($booking->id)->lockForUpdate()->firstOrFail();
        $booking->refresh();

        if ($booking->unit_id != $unitId) {
            throw new ReservationException("Cette réservation vient d'être modifiée. Rechargez la page et réessayez.");
        }

        if (! $booking->canTransitionTo($to)) {
            throw new ReservationException(sprintf(
                'Impossible de passer une réservation « %s » au statut « %s ».',
                $booking->statusLabel(),
                config("reservations.statuses.{$to}.label", $to),
            ));
        }

        $attributes = ['status' => $to];

        switch ($to) {
            case BookingRequest::STATUS_CONFIRMED:
                $available = $booking->unit->isAvailable(
                    $booking->check_in->toDateString(),
                    $booking->check_out->toDateString(),
                    $booking->id,
                );
                if (! $available) {
                    throw new ReservationException('Ces dates sont déjà prises par une autre réservation confirmée ou un blocage.');
                }
                $attributes['confirmed_at'] = now();
                break;

            case BookingRequest::STATUS_CHECKED_IN:
                if (now()->startOfDay()->lt($booking->check_in)) {
                    throw new ReservationException('L\'arrivée ne peut être enregistrée qu\'à partir du '.$booking->check_in->format('d/m/Y').'.');
                }
                $attributes['checked_in_at'] = now();
                break;

            case BookingRequest::STATUS_CHECKED_OUT:
                $attributes['checked_out_at'] = now();
                // Early departure: the remaining nights become available again.
                if (now()->startOfDay()->lt($booking->check_out) && now()->startOfDay()->gt($booking->check_in)) {
                    $context['note'] = trim(($context['note'] ?? '').' Départ anticipé (prévu le '.$booking->check_out->format('d/m/Y').').');
                    $attributes['check_out'] = now()->toDateString();
                }
                break;

            case BookingRequest::STATUS_NO_SHOW:
                if (now()->startOfDay()->lt($booking->check_in)) {
                    throw new ReservationException('Un no-show ne peut être déclaré qu\'à partir du jour d\'arrivée prévu.');
                }
                $attributes['no_show_at'] = now();
                break;

            case BookingRequest::STATUS_CANCELLED:
                if (blank($context['cancellation_reason'] ?? null) || blank($context['cancelled_by'] ?? null)) {
                    throw new ReservationException('Indiquez le motif de l\'annulation et qui annule.');
                }
                $attributes['cancelled_at'] = now();
                $attributes['cancellation_reason'] = $context['cancellation_reason'];
                $attributes['cancelled_by'] = $context['cancelled_by'];
                break;
        }

        $from = $booking->status;

        $booking->update($attributes);

        $booking->statusChanges()->create([
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => $by?->id,
            'note' => $context['note'] ?? ($to === BookingRequest::STATUS_CANCELLED ? $context['cancellation_reason'] : null),
        ]);
    }

    private function lockUnit(int $unitId): void
    {
        Unit::whereKey($unitId)->lockForUpdate()->first();
    }

    private function sendStatusMail(BookingRequest $booking): void
    {
        try {
            Mail::to($booking->email)->send(new BookingStatusMail($booking->fresh('unit')));
        } catch (\Throwable $e) {
            // The status change is saved; a mail failure must not undo it.
            \Illuminate\Support\Facades\Log::error('Status email failed', ['booking' => $booking->reference, 'error' => $e->getMessage()]);
        }
    }
}
