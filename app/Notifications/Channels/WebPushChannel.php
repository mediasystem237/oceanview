<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Notifications\ExtranetNotification;
use App\Services\WebPushSender;

class WebPushChannel
{
    public function send(User $notifiable, ExtranetNotification $notification): void
    {
        $data = $notification->toArray($notifiable);
        $message = ['title' => $data['title'], 'body' => $data['body'], 'url' => $data['url'], 'tag' => $data['kind']];

        // After the response: a visitor sending a booking request never waits for the push services.
        dispatch(fn () => app(WebPushSender::class)->send($notifiable, $message))->afterResponse();
    }
}
