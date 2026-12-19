<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:prune-login-logs')->dailyAt('02:00');
Schedule::command('app:send-schedule-reminders')->dailyAt('08:00');
Schedule::command('app:send-invoice-due-soon')->dailyAt('07:00');
