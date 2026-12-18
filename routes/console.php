<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('bookings:complete-expired')->everyMinute();
Schedule::command('bookings:expire-unpaid-holds')->everyMinute();
Schedule::command('venues:execute-operation-plans')->everyMinute();
Schedule::command('bookings:remind-upcoming')->everyMinute()->withoutOverlapping(5);
