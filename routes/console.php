<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('properties:expire')->daily();
Schedule::command('properties:purge-archived')->daily();
Schedule::command('saved-searches:notify')->hourly()->withoutOverlapping();
Schedule::command('email-logs:prune')->daily();
Schedule::command('cache:prune-expired')->hourly()->withoutOverlapping();
