<?php

use App\Modules\Certificates\Services\CertificateStatusService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('certificates:expire', function () {
    $expired = app(CertificateStatusService::class)->expireDue();

    $this->info("Sertifikat kedaluwarsa diproses: {$expired}.");
})->purpose('Tandai sertifikat digital yang melewati masa berlaku sebagai kedaluwarsa');

Schedule::command('app:prune-login-logs')->dailyAt('02:00');
Schedule::command('app:send-schedule-reminders')->dailyAt('08:00');
Schedule::command('app:send-invoice-due-soon')->dailyAt('07:00');
Schedule::command('certificates:expire')->dailyAt('00:10');
