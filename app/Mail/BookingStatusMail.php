<?php

namespace App\Mail;

use App\Models\BookingRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public BookingRequest $bookingRequest)
    {
    }

    public function envelope(): Envelope
    {
        $hotel = config('hotel.name');
        $reference = $this->bookingRequest->reference;

        $subject = match ($this->bookingRequest->status) {
            BookingRequest::STATUS_CONFIRMED => "Réservation confirmée — {$hotel} ({$reference})",
            BookingRequest::STATUS_CANCELLED => "Réservation annulée — {$hotel} ({$reference})",
            default => "Votre demande de réservation — {$hotel}",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.booking-requests.status-updated',
        );
    }
}
