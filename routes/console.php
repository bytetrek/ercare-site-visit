<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Send the queued emails and notifications. cPanel can't keep a queue worker running,
// so its cron job runs "schedule:run" every minute and this empties the queue each time.
Schedule::command('queue:work --stop-when-empty')->everyMinute()->withoutOverlapping();
