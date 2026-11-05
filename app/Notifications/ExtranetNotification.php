<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * Base of the bell-icon notifications of the extranet (stored in the database only;
 * emails are sent separately by the existing mailables).
 */
abstract class ExtranetNotification extends Notification
{
    use Queueable;

    /** @return array{kind: string, title: string, body: string, url: string} */
    abstract protected function payload(): array;

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return $this->payload();
    }

    /** Active extranet users (managers only when $managersOnly). A failure never breaks the caller. */
    public static function dispatchToTeam(self $notification, bool $managersOnly = false): void
    {
        try {
            User::query()
                ->whereNull('deactivated_at')
                ->where(fn ($q) => $q->whereNull('invitation_token')->orWhereNotNull('invitation_accepted_at'))
                ->when($managersOnly, fn ($q) => $q->where('role', User::ROLE_MANAGER))
                ->get()
                ->each->notify($notification);
        } catch (\Throwable $e) {
            Log::error('Extranet notification failed', ['notification' => $notification::class, 'error' => $e->getMessage()]);
        }
    }
}
