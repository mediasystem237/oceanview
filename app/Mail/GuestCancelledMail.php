<?php

namespace App\Mail;

use App\Models\BookingRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the manager a guest cancelled online (they may have money to refund). */
class GuestCancelledMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public BookingRequest $bookingRequest)
    {
        $this->locale('fr');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Annulation en ligne — '.$this->bookingRequest->reference.' ('.$this->bookingRequest->name.')',
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.booking-requests.guest-cancelled');
    }
}
