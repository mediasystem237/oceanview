<?php

use Illuminate\Support\Facades\Schedule;

// Requires the server cron: * * * * * php /path/to/artisan schedule:run
Schedule::command('reservations:purge-stale')->dailyAt('03:00');
Schedule::command('model:prune', ['--model' => [\App\Models\LoginEvent::class]])->dailyAt('03:30');

// Bell notifications already read are kept 90 days.
Schedule::command('notifications:prune')->dailyAt('03:45');
