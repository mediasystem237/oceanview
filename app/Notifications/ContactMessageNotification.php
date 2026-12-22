<?php

namespace App\Notifications;

use Illuminate\Support\Str;

class ContactMessageNotification extends ExtranetNotification
{
    public function __construct(private string $name, private string $email, private string $message)
    {
    }

    public function type(): string
    {
        return 'contact';
    }

    protected function payload(): array
    {
        return [
            'kind' => 'booking',
            'title' => 'Message de '.Str::limit($this->name, 60),
            'body' => Str::limit($this->email.' · '.$this->message, 140),
            // The full message is in the email: the notification leads to the list.
            'url' => route('admin.notifications.index', absolute: false),
        ];
    }
}
