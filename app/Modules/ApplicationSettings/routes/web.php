<?php

use App\Modules\ApplicationSettings\Http\Controllers\AssessmentTemplateController;
use App\Modules\ApplicationSettings\Http\Controllers\CertificateController;
use App\Modules\ApplicationSettings\Http\Controllers\DashboardController;
use App\Modules\ApplicationSettings\Http\Controllers\IdentityController;
use App\Modules\ApplicationSettings\Http\Controllers\LogoController;
use App\Modules\ApplicationSettings\Http\Controllers\NotificationController;
use App\Modules\ApplicationSettings\Http\Controllers\NumberingController;
use App\Modules\ApplicationSettings\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Pengaturan Aplikasi (Sprint 23A)
|--------------------------------------------------------------------------
|
| Seluruh endpoint pengelolaan berada di balik autentikasi, role superadmin,
| dan permission `settings.view` / `settings.update`. Logo aplikasi dapat
| dibaca publik melalui route terkontrol dari disk privat.
|
*/

Route::get('/app-logo', [LogoController::class, 'show'])->name('app.logo');

Route::middleware(['auth', 'role:superadmin'])
    ->prefix('admin/application-settings')
    ->name('admin.application-settings.')
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('permission:settings.view')
            ->name('dashboard');

        Route::middleware('permission:settings.view')->group(function (): void {
            Route::get('/identitas', [IdentityController::class, 'edit'])->name('identity.edit');
            Route::get('/penomoran', [NumberingController::class, 'edit'])->name('numbering.edit');
            Route::get('/template-asesmen', [AssessmentTemplateController::class, 'edit'])->name('assessment.edit');
            Route::get('/sertifikat', [CertificateController::class, 'edit'])->name('certificate.edit');
            Route::get('/notifikasi', [NotificationController::class, 'edit'])->name('notification.edit');
            Route::get('/pembayaran', [PaymentController::class, 'edit'])->name('payment.edit');
        });

        Route::middleware('permission:settings.update')->group(function (): void {
            Route::put('/identitas', [IdentityController::class, 'update'])->name('identity.update');
            Route::post('/identitas/logo', [IdentityController::class, 'uploadLogo'])->name('identity.logo.upload');
            Route::delete('/identitas/logo', [IdentityController::class, 'deleteLogo'])->name('identity.logo.delete');
            Route::put('/penomoran', [NumberingController::class, 'update'])->name('numbering.update');
            Route::put('/template-asesmen', [AssessmentTemplateController::class, 'update'])->name('assessment.update');
            Route::put('/sertifikat', [CertificateController::class, 'update'])->name('certificate.update');
            Route::put('/sertifikat/penomoran', [CertificateController::class, 'updateNumbering'])->name('certificate.numbering.update');
            Route::put('/notifikasi', [NotificationController::class, 'update'])->name('notification.update');
            Route::put('/pembayaran', [PaymentController::class, 'update'])->name('payment.update');
        });
    });
