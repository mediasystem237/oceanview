<?php

namespace App\Notifications;

/** A ready-made alert from the scheduler (morning summary, unanswered requests). */
class TeamAlertNotification extends ExtranetNotification
{
    public function __construct(private string $type, private string $title, private string $body, private string $url)
    {
    }

    public function type(): string
    {
        return $this->type;
    }

    protected function payload(): array
    {
        return ['kind' => $this->type, 'title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }
}
