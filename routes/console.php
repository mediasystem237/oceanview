<?php

use Illuminate\Support\Facades\Schedule;

// Requires the server cron: * * * * * php /path/to/artisan schedule:run
Schedule::command('reservations:purge-stale')->dailyAt('03:00');
