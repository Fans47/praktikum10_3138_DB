<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * TICKET RESERVATION SCHEDULER
 * Release expired ticket reservations every 2 minutes
 * This ensures tickets reserved >15 minutes without payment are released back to the pool
 */
Schedule::command('tickets:release-expired')->everyTwoMinutes()
         ->onOneServer() // Ensure command runs only on one server
         ->runInBackground();

