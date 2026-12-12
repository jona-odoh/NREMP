<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('remp:backup')
    ->dailyAt('02:00')
    ->timezone('Africa/Lagos')
    ->withoutOverlapping();

Schedule::command('remp:notify-expiring-subscriptions')
    ->dailyAt('08:00')
    ->timezone('Africa/Lagos')
    ->withoutOverlapping();

Schedule::command('remp:expire-subscriptions')
    ->dailyAt('00:00')
    ->timezone('Africa/Lagos')
    ->withoutOverlapping();
