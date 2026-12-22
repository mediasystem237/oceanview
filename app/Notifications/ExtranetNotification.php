<?php

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Base of the extranet alerts: kept in the bell icon, and pushed to the devices of the users
 * who want that kind of alert (emails are sent separately by the existing mailables).
 */
abstract class ExtranetNotification extends Notification
{
    use Queueable;

    /** Key of config('webpush.types'), used by each user's preferences. */
    abstract public function type(): string;

    /** @return array{kind: string, title: string, body: string, url: string} */
    abstract protected function payload(): array;

    public function via(object $notifiable): array
    {
        return $notifiable instanceof User && $notifiable->wantsPush($this->type())
            ? ['database', WebPushChannel::class]
            : ['database'];
    }

    private ?array $payloadCache = null;

    public function toArray(object $notifiable): array
    {
        // Same content for every recipient: build it (and run its queries) only once.
        return $this->payloadCache ??= $this->payload();
    }

    /**
     * Active extranet users (managers only when $managersOnly). A failure never breaks the caller.
     *
     * Pass a closure that builds the notification: its arguments (eager loads, fresh()...) are then
     * evaluated inside the protection, and a failing recipient does not stop the others.
     *
     * @param  self|\Closure(): self  $notification
     */
    public static function dispatchToTeam(self|\Closure $notification, bool $managersOnly = false): void
    {
        try {
            $notification = $notification instanceof \Closure ? $notification() : $notification;

            $recipients = User::query()
                ->whereNull('deactivated_at')
                ->where(fn ($q) => $q->whereNull('invitation_token')->orWhereNotNull('invitation_accepted_at'))
                ->when($managersOnly, fn ($q) => $q->where('role', User::ROLE_MANAGER))
                ->get();
        } catch (\Throwable $e) {
            Log::error('Extranet notification failed', ['error' => $e->getMessage()]);

            return;
        }

        foreach ($recipients as $user) {
            try {
                $user->notify($notification);
            } catch (\Throwable $e) {
                Log::error('Extranet notification failed', ['notification' => $notification::class, 'user' => $user->id, 'error' => $e->getMessage()]);
            }
        }
    }
}
