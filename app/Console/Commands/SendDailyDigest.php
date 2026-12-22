<?php

namespace App\Console\Commands;

use App\Models\BookingRequest;
use App\Notifications\ExtranetNotification;
use App\Notifications\TeamAlertNotification;
use Illuminate\Console\Command;

class SendDailyDigest extends Command
{
    protected $signature = 'notifications:daily-digest';

    protected $description = 'Envoie à l\'équipe le résumé du jour';

    public function handle(): int
    {
        $today = today()->toDateString();
        $arrivals = BookingRequest::where('status', BookingRequest::STATUS_CONFIRMED)->where('check_in', $today)->count();
        $departures = BookingRequest::with('payments')->where('status', BookingRequest::STATUS_CHECKED_IN)->where('check_out', '<=', $today)->get();
        $pending = BookingRequest::where('status', BookingRequest::STATUS_PENDING)->count();

        $parts = [];
        if ($arrivals) {
            $parts[] = $arrivals.' arrivée(s)';
        }
        if ($departures->isNotEmpty()) {
            $due = $departures->sum(fn (BookingRequest $b) => max(0, $b->balance() ?? 0));
            $parts[] = $departures->count().' départ(s)'.($due > 0 ? ', '.number_format($due, 0, ',', ' ').' FCFA à encaisser' : '');
        }
        if ($pending) {
            $parts[] = $pending.' demande(s) en attente';
        }

        if ($parts) {
            ExtranetNotification::dispatchToTeam(new TeamAlertNotification(
                'digest', 'Aujourd\'hui à Ocean View', implode(' · ', $parts), route('admin.dashboard', absolute: false),
            ));
        }

        return self::SUCCESS;
    }
}
