<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('scan:uptime')->everyFiveMinutes()->withoutOverlapping()->runInBackground();
Schedule::command('scan:robots')->hourly()->withoutOverlapping()->runInBackground();
Schedule::command('scan:dns')->hourly()->withoutOverlapping()->runInBackground();
Schedule::command('scan:certificates')->dailyAt('08:00')->withoutOverlapping()->runInBackground();
Schedule::command('scan:opengraph')->dailyAt('08:00')->withoutOverlapping()->runInBackground();
Schedule::command('scan:consoles')->daily()->withoutOverlapping();
Schedule::command('scan:visual-diffs')->daily()->withoutOverlapping();
Schedule::command('scan:crawler')->weekly()->withoutOverlapping();
Schedule::command('horizon:snapshot')->everyFiveMinutes();
