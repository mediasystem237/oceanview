<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Invitation à rejoindre l\'administration '.config('hotel.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.users.invitation',
            with: [
                'acceptUrl' => route('invitations.accept', $this->user->invitation_token),
            ],
        );
    }
}
