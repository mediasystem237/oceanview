<?php

namespace App\Mail;

use App\Models\BookingRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Sent to the guest right after a website request, in the language they used. */
class BookingReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public BookingRequest $bookingRequest)
    {
        $this->locale($bookingRequest->locale ?: 'fr');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('Demande reçue — :hotel (:reference)', ['hotel' => config('hotel.name'), 'reference' => $this->bookingRequest->reference]),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.booking-requests.received');
    }
}
