<?php

use Illuminate\Support\Facades\Schedule;

// Prices: each source has its own interval (price_sources.interval_seconds); this checks every 15 s.
Schedule::command('prices:refresh')->everyFifteenSeconds()->withoutOverlapping(2)->runInBackground();

Schedule::command('prices:prune')->dailyAt('03:30');
Schedule::command('db:backup')->dailyAt('04:00');
Schedule::command('horizon:snapshot')->everyFiveMinutes();
Schedule::command('orders:expire')->everyFiveMinutes();
