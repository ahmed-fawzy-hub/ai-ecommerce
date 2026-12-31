<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:make-admin {email} {--revoke : Remove admin access instead}', function (string $email) {
    $user = \App\Models\User::where('email', $email)->first();

    if (! $user) {
        $this->error("No user with email {$email}.");

        return 1;
    }

    $user->forceFill(['is_admin' => ! $this->option('revoke')])->save();

    $this->info($this->option('revoke')
        ? "{$user->email} can no longer open the admin panel."
        : "{$user->email} is now an admin.");

    return 0;
})->purpose('Give a user access to the admin panel (or take it away with --revoke)');

// Queued emails (e.g. the welcome email). On a host without a long-running worker, the cron job
// "* * * * * php artisan schedule:run" sends them every minute.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping();

// Remove expired password reset tokens.
Schedule::command('auth:clear-resets')->daily();
