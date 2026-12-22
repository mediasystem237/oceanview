<?php

namespace App\Notifications;

use Illuminate\Support\Str;

class LoginLockoutNotification extends ExtranetNotification
{
    public function __construct(private string $email, private ?string $ip)
    {
    }

    public function type(): string
    {
        return 'security';
    }

    protected function payload(): array
    {
        return [
            'kind' => 'security',
            'title' => 'Connexion bloquée après 5 essais',
            'body' => Str::limit($this->email, 100).($this->ip ? ' · IP '.$this->ip : ''),
            'url' => route('admin.login-events.index', ['alerts' => 1], absolute: false),
        ];
    }
}
