<?php

use App\Modules\WhatsAppNotification\Http\Controllers\DashboardController;
use App\Modules\WhatsAppNotification\Http\Controllers\HistoryController;
use App\Modules\WhatsAppNotification\Http\Controllers\NotificationLogController;
use App\Modules\WhatsAppNotification\Http\Controllers\ProgressController;
use App\Modules\WhatsAppNotification\Http\Controllers\SendController;
use App\Modules\WhatsAppNotification\Http\Controllers\SenderSettingController;
use App\Modules\WhatsAppNotification\Http\Controllers\TemplateController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul WhatsApp Notification & Certification Progress (Sprint 21C)
|--------------------------------------------------------------------------
|
| Click-to-Chat (https://wa.me) saja: tidak ada WhatsApp API/gateway dan
| status confirmed_sent hanya konfirmasi manual pengirim.
|
*/

Route::middleware(['auth', 'role:superadmin|admin_lsp|asesor'])
    ->prefix('whatsapp')
    ->name('whatsapp.')
    ->group(function (): void {
        Route::middleware('permission:whatsapp.view')->group(function (): void {
            Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

            Route::get('/kirim', [SendController::class, 'index'])->name('send.index');
            Route::get('/kirim/{registration}', [SendController::class, 'preview'])
                ->whereNumber('registration')
                ->name('send.preview');
            Route::post('/kirim', [SendController::class, 'store'])->name('send.store');

            Route::get('/notifikasi/{log}', [NotificationLogController::class, 'show'])
                ->whereNumber('log')
                ->name('logs.show');
            Route::put('/notifikasi/{log}', [NotificationLogController::class, 'update'])
                ->whereNumber('log')
                ->name('logs.update');
            Route::post('/notifikasi/{log}/buka', [NotificationLogController::class, 'open'])
                ->whereNumber('log')
                ->name('logs.open');
            Route::post('/notifikasi/{log}/konfirmasi', [NotificationLogController::class, 'confirm'])
                ->whereNumber('log')
                ->name('logs.confirm');
            Route::post('/notifikasi/{log}/batal', [NotificationLogController::class, 'cancel'])
                ->whereNumber('log')
                ->name('logs.cancel');

            Route::get('/progress', [ProgressController::class, 'index'])->name('progress.index');
            Route::get('/progress/{registration}', [ProgressController::class, 'show'])
                ->whereNumber('registration')
                ->name('progress.show');

            Route::get('/pengaturan-nomor', [SenderSettingController::class, 'edit'])->name('sender.edit');
            Route::put('/pengaturan-nomor', [SenderSettingController::class, 'update'])->name('sender.update');
        });

        Route::middleware('permission:whatsapp.template.view')->group(function (): void {
            Route::get('/template', [TemplateController::class, 'index'])->name('templates.index');
        });

        Route::middleware('permission:whatsapp.template.manage')->group(function (): void {
            Route::get('/template/baru', [TemplateController::class, 'create'])->name('templates.create');
            Route::post('/template', [TemplateController::class, 'store'])->name('templates.store');
            Route::get('/template/{template}/edit', [TemplateController::class, 'edit'])
                ->whereNumber('template')
                ->name('templates.edit');
            Route::put('/template/{template}', [TemplateController::class, 'update'])
                ->whereNumber('template')
                ->name('templates.update');
            Route::delete('/template/{template}', [TemplateController::class, 'destroy'])
                ->whereNumber('template')
                ->name('templates.destroy');
        });

        Route::middleware('permission:whatsapp.history.view')->group(function (): void {
            Route::get('/riwayat', [HistoryController::class, 'index'])->name('history.index');
        });

        Route::middleware('permission:whatsapp.history.export')->group(function (): void {
            Route::get('/riwayat/export', [HistoryController::class, 'export'])->name('history.export');
        });
    });
