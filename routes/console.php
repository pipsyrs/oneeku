<?php

use App\Services\EpisodeSyncSchedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

// Lets the settings page warn when nothing runs the scheduler.
Schedule::call(fn () => Cache::put('scheduler.heartbeat', now()->getTimestamp(), 600))->everyMinute()->name('heartbeat');

Schedule::command('anime:sync')->everySixHours()->withoutOverlapping();
Schedule::command('imdb:sync')->dailyAt('04:40')->withoutOverlapping();

// The real interval, time and timezone come from the dashboard settings.
Schedule::command('episodes:sync --all --scheduled')->everyMinute()
    ->when(fn () => EpisodeSyncSchedule::load()->isDue())
    ->withoutOverlapping(60)
    ->runInBackground();
