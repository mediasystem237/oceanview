<?php

namespace App\Notifications;

use App\Models\BookingRequest;

class NewBookingRequestNotification extends ExtranetNotification
{
    public function __construct(private BookingRequest $booking)
    {
    }

    public function type(): string
    {
        return 'booking';
    }

    protected function payload(): array
    {
        $b = $this->booking;
        $flag = $b->guest?->isAtRisk() ? ' · client signalé' : '';

        return [
            'kind' => $b->guest?->isAtRisk() ? 'warning' : 'booking',
            'title' => 'Nouvelle demande · '.$b->name.$flag,
            'body' => sprintf('%s · du %s au %s (%d nuit(s))', $b->unit->getTranslation('name', 'fr'), $b->check_in->format('d/m'), $b->check_out->format('d/m'), $b->nights()),
            'url' => route('admin.booking-requests.show', $b, absolute: false),
        ];
    }
}
