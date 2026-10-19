<?php

namespace App\Mail;

use App\Models\BookingRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Confirmation, refusal or cancellation sent to the guest, in the language they booked in. */
class BookingStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public BookingRequest $bookingRequest)
    {
        $this->locale($bookingRequest->locale ?: 'fr');
    }

    public function envelope(): Envelope
    {
        $replace = ['hotel' => config('hotel.name'), 'reference' => $this->bookingRequest->reference];

        $subject = match ($this->bookingRequest->status) {
            BookingRequest::STATUS_CONFIRMED => __('Réservation confirmée — :hotel (:reference)', $replace),
            BookingRequest::STATUS_CANCELLED => __('Réservation annulée — :hotel (:reference)', $replace),
            default => __('Votre demande de réservation — :hotel', $replace),
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.booking-requests.status-updated');
    }
}
