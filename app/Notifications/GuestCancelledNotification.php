<?php

namespace App\Notifications;

use App\Models\BookingRequest;

class GuestCancelledNotification extends ExtranetNotification
{
    public function __construct(private BookingRequest $booking)
    {
    }

    public function type(): string
    {
        return 'cancelled';
    }

    protected function payload(): array
    {
        $b = $this->booking;
        $paid = $b->amountPaid();

        return [
            'kind' => 'cancelled',
            'title' => 'Annulation en ligne · '.$b->name,
            'body' => sprintf('%s · %s', $b->reference, $paid > 0 ? number_format($paid, 0, ',', ' ').' FCFA déjà encaissés : remboursement à étudier' : 'aucun encaissement'),
            'url' => route('admin.booking-requests.show', $b, absolute: false),
        ];
    }
}
