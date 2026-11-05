<?php

namespace App\Notifications;

class LoginLockoutNotification extends ExtranetNotification
{
    public function __construct(private string $email, private ?string $ip)
    {
    }

    protected function payload(): array
    {
        return [
            'kind' => 'security',
            'title' => 'Connexion bloquée après 5 essais',
            'body' => $this->email.($this->ip ? ' · IP '.$this->ip : ''),
            'url' => route('admin.login-events.index', ['alerts' => 1], absolute: false),
        ];
    }
}
