<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('payments:expire-manual')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('escrow:release-due')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('escrow:auto-attend')->everyFifteenMinutes()->withoutOverlapping();
