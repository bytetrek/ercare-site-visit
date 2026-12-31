<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Send the queued emails and notifications. cPanel can't keep a queue worker running,
// so its cron job runs "schedule:run" every minute and this empties the queue each time.
// An email that fails (a brief mail-server error) is tried again a minute later, 3 times in all.
Schedule::command('queue:work --stop-when-empty --tries=3 --backoff=60')->everyMinute()->withoutOverlapping();
