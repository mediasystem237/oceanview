<?php

namespace App\Console\Commands;

use App\Models\BookingRequest;
use App\Notifications\ExtranetNotification;
use App\Notifications\TeamAlertNotification;
use Illuminate\Console\Command;

class RemindPendingRequests extends Command
{
    protected $signature = 'notifications:remind-pending {--hours=2}';

    protected $description = 'Relance l\'équipe sur les demandes restées sans réponse';

    public function handle(): int
    {
        $waiting = BookingRequest::where('status', BookingRequest::STATUS_PENDING)
            ->whereNull('reminded_at')
            ->where('created_at', '<=', now()->subHours((int) $this->option('hours')));

        $ids = $waiting->pluck('id');
        if ($ids->isEmpty()) {
            return self::SUCCESS;
        }

        // Marked first: a request is reminded once, even if the sending is interrupted.
        BookingRequest::whereKey($ids)->toBase()->update(['reminded_at' => now()]);

        ExtranetNotification::dispatchToTeam(new TeamAlertNotification(
            'reminder',
            $ids->count().' demande(s) sans réponse',
            'Un client attend votre confirmation.',
            route('admin.booking-requests.index', ['status' => 'pending'], absolute: false),
        ));

        return self::SUCCESS;
    }
}
