<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Deletes bell notifications that were read more than N days ago (unread ones are kept). */
class PruneNotifications extends Command
{
    protected $signature = 'notifications:prune {--days=90}';

    protected $description = 'Supprime les notifications de la cloche déjà lues depuis plus de N jours';

    public function handle(): int
    {
        $deleted = DB::table('notifications')
            ->whereNotNull('read_at')
            ->where('created_at', '<', now()->subDays((int) $this->option('days')))
            ->delete();

        $this->info($deleted.' notification(s) supprimée(s).');

        return self::SUCCESS;
    }
}
