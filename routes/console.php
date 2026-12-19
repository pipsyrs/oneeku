<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('anime:sync')->everySixHours()->withoutOverlapping();
Schedule::command('episodes:sync')->everyThreeHours(20)->withoutOverlapping();
Schedule::command('imdb:sync')->dailyAt('04:40')->withoutOverlapping();
