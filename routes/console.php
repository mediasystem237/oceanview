<?php

use Illuminate\Support\Facades\Schedule;

// Requires the server cron: * * * * * php /path/to/artisan schedule:run
Schedule::command('reservations:purge-stale')->dailyAt('03:00');
Schedule::command('model:prune', ['--model' => [\App\Models\LoginEvent::class, \App\Models\ExtranetVisit::class]])->dailyAt('03:30');

// Alerts sent to the team's phones.
Schedule::command('notifications:daily-digest')->dailyAt('07:00');
Schedule::command('notifications:remind-pending')->everyFifteenMinutes()->between('07:00', '21:00');

// Bell notifications already read are kept 90 days.
Schedule::command('notifications:prune')->dailyAt('03:45');
