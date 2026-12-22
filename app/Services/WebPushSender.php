<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/** Sends a notification to the phones and computers of one user. Never throws. */
class WebPushSender
{
    public function isConfigured(): bool
    {
        return filled(config('webpush.public_key')) && filled(config('webpush.private_key'));
    }

    /**
     * @param  array{title: string, body: string, url: string, tag?: string}  $message
     * @return int Devices the push service accepted the message for.
     */
    public function send(User $user, array $message): int
    {
        $devices = PushSubscription::where('user_id', $user->id)->get()->keyBy('endpoint');
        if ($devices->isEmpty() || ! $this->isConfigured()) {
            return 0;
        }

        try {
            $push = new WebPush(['VAPID' => [
                'subject' => config('webpush.subject'),
                'publicKey' => config('webpush.public_key'),
                'privateKey' => config('webpush.private_key'),
            ]], ['TTL' => 86400, 'urgency' => 'high'], 5);

            $payload = json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            foreach ($devices as $device) {
                $push->queueNotification(Subscription::create([
                    'endpoint' => $device->endpoint,
                    'publicKey' => $device->public_key,
                    'authToken' => $device->auth_token,
                ]), $payload);
            }

            $sent = 0;
            foreach ($push->flush() as $report) {
                if ($report->isSuccess()) {
                    $sent++;
                } elseif ($report->isSubscriptionExpired()) {
                    // The browser forgot the subscription: stop sending to it.
                    PushSubscription::where('endpoint_hash', PushSubscription::hashFor($report->getEndpoint()))->delete();
                } else {
                    Log::warning('Web push refused', ['user' => $user->id, 'reason' => $report->getReason()]);
                }
            }

            return $sent;
        } catch (\Throwable $e) {
            Log::error('Web push failed', ['user' => $user->id, 'error' => $e->getMessage()]);

            return 0;
        }
    }
}
