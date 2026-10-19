<?php

namespace App\Console\Commands;

use App\Models\BookingRequest;
use Illuminate\Console\Command;

/**
 * Deletes booking requests that never turned into a stay (pending or refused,
 * no payment) after the retention period announced on the privacy page.
 */
class PurgeStaleBookingRequests extends Command
{
    protected $signature = 'reservations:purge-stale {--months=12} {--dry-run}';

    protected $description = 'Supprime les demandes de réservation non abouties plus anciennes que la durée de conservation';

    public function handle(): int
    {
        $cutoff = now()->subMonths((int) $this->option('months'));

        $stale = BookingRequest::whereIn('status', [BookingRequest::STATUS_PENDING, BookingRequest::STATUS_REFUSED])
            ->where('created_at', '<', $cutoff)
            ->whereDoesntHave('payments')
            ->get();

        if ($this->option('dry-run')) {
            $this->info($stale->count().' demande(s) seraient supprimées.');

            return self::SUCCESS;
        }

        $stale->each->delete();
        $this->info($stale->count().' demande(s) supprimée(s).');

        return self::SUCCESS;
    }
}
