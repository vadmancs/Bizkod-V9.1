<?php

use App\Services\Booking\Deadlines;
use App\Services\Verification\VerificationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| The timers of the booking flow (see App\Services\Booking\Deadlines).
| On a server, cron runs `php artisan schedule:run` every minute.
| Locally: `php artisan schedule:work`.
*/
Artisan::command('bookings:process-deadlines', function (Deadlines $deadlines) {
    $this->info($deadlines->process().' booking(s) moved on.');
})->purpose('Pay out, refund or close bookings whose deadline has passed');

Artisan::command('bookings:purge-locations', function (Deadlines $deadlines) {
    $this->info($deadlines->purgeOldLocations().' GPS point(s) deleted.');
})->purpose('Delete GPS points of bookings closed more than 30 days ago');

/*
| Guide verification (see App\Services\Verification\VerificationService).
*/
Artisan::command('verification:daily', function (VerificationService $verification) {
    $this->info($verification->expireLicences().' licence(s) expired, '.$verification->sendLicenceReminders().' reminder(s) sent.');
})->purpose('Hide the tours of guides whose licence expired and remind guides whose licence expires soon');

Artisan::command('verification:call-reminders', function (VerificationService $verification) {
    $this->info($verification->sendCallReminders().' call reminder(s) sent.');
})->purpose('Remind guides one hour before their verification call');

Schedule::command('verification:daily')->dailyAt('06:00');
Schedule::command('verification:call-reminders')->everyFiveMinutes();
Schedule::command('bookings:process-deadlines')->everyMinute();
Schedule::command('bookings:purge-locations')->daily();
