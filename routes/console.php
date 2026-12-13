<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('reservations:expirer')->everyFiveMinutes();
Schedule::command('agent:executer')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('paiements:expirer')->everyFiveMinutes();
Schedule::command('cautions:liberer')->hourly();