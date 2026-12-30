<?php

use App\Modules\BackupRestore\Http\Controllers\BackupController;
use App\Modules\BackupRestore\Http\Controllers\DashboardController;
use App\Modules\BackupRestore\Http\Controllers\RestoreController;
use App\Modules\BackupRestore\Http\Controllers\RetentionController;
use App\Modules\BackupRestore\Http\Controllers\ScheduleController;
use App\Modules\BackupRestore\Http\Controllers\StorageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Backup & Restore (Sprint 23B)
|--------------------------------------------------------------------------
|
| Seluruh endpoint berada di balik autentikasi, role internal, permission
| katalog `backup.*` granular, dan policy BackupPolicy. Restore hanya untuk
| Superadmin serta tidak pernah dieksekusi melalui request GET.
|
| Route lama `/admin/backup-restore` dipertahankan untuk kompatibilitas dan
| tersedia alias `/admin/backup` dengan nama route `admin.backup.*`.
|
*/

$registerBackupRoutes = static function (string $prefix, string $namePrefix): void {
    Route::prefix($prefix)
        ->name($namePrefix)
        ->group(function (): void {
            Route::get('/', [DashboardController::class, 'index'])
                ->middleware('permission:backup.view|backup.manage')
                ->name('dashboard');

            Route::middleware('permission:backup.create|backup.create_database|backup.create_files|backup.create_full|backup.manage')->group(function (): void {
                Route::get('/buat', [BackupController::class, 'create'])->name('create');
                Route::post('/', [BackupController::class, 'store'])->name('store');
            });

            Route::middleware('permission:backup.view_history|backup.manage')->group(function (): void {
                Route::get('/riwayat', [DashboardController::class, 'history'])->name('history.index');
                Route::get('/riwayat-restore', [RestoreController::class, 'history'])->name('restore-history.index');
            });

            Route::get('/riwayat/{backupRecord}', [BackupController::class, 'show'])
                ->whereNumber('backupRecord')
                ->middleware('permission:backup.view|backup.view_history|backup.manage')
                ->name('history.show');
            Route::get('/riwayat/{backupRecord}/unduh', [BackupController::class, 'download'])
                ->whereNumber('backupRecord')
                ->middleware('permission:backup.download|backup.manage')
                ->name('history.download');
            Route::post('/riwayat/{backupRecord}/verifikasi', [BackupController::class, 'verify'])
                ->whereNumber('backupRecord')
                ->middleware('permission:backup.verify|backup.manage')
                ->name('history.verify');
            Route::post('/riwayat/{backupRecord}/proteksi', [BackupController::class, 'protect'])
                ->whereNumber('backupRecord')
                ->middleware('permission:backup.delete|backup.manage')
                ->name('history.protect');
            Route::delete('/riwayat/{backupRecord}', [BackupController::class, 'destroy'])
                ->whereNumber('backupRecord')
                ->middleware('permission:backup.delete|backup.manage')
                ->name('history.destroy');

            Route::middleware('permission:backup.verify|backup.manage')->group(function (): void {
                Route::get('/verifikasi', [BackupController::class, 'verifyIndex'])->name('verify.index');
                Route::post('/verifikasi/{backupRecord}', [BackupController::class, 'verify'])
                    ->whereNumber('backupRecord')
                    ->name('verify.run');
            });

            Route::middleware('permission:backup.manage_schedule|backup.manage')->group(function (): void {
                Route::get('/jadwal', [ScheduleController::class, 'index'])->name('schedules.index');
                Route::post('/jadwal', [ScheduleController::class, 'store'])->name('schedules.store');
                Route::put('/jadwal/{schedule}', [ScheduleController::class, 'update'])
                    ->whereNumber('schedule')
                    ->name('schedules.update');
                Route::post('/jadwal/{schedule}/toggle', [ScheduleController::class, 'toggle'])
                    ->whereNumber('schedule')
                    ->name('schedules.toggle');
                Route::post('/jadwal/{schedule}/jalankan', [ScheduleController::class, 'runNow'])
                    ->whereNumber('schedule')
                    ->name('schedules.run');
                Route::delete('/jadwal/{schedule}', [ScheduleController::class, 'destroy'])
                    ->whereNumber('schedule')
                    ->name('schedules.destroy');
            });

            Route::middleware('permission:backup.manage_retention|backup.manage')->group(function (): void {
                Route::get('/retensi', [RetentionController::class, 'index'])->name('retention.index');
                Route::put('/retensi', [RetentionController::class, 'update'])->name('retention.update');
                Route::post('/retensi/jalankan', [RetentionController::class, 'prune'])->name('retention.prune');
            });

            Route::middleware('permission:backup.manage_storage|backup.manage')->group(function (): void {
                Route::get('/penyimpanan', [StorageController::class, 'index'])->name('storage.index');
                Route::put('/penyimpanan', [StorageController::class, 'update'])->name('storage.update');
                Route::post('/penyimpanan/uji', [StorageController::class, 'test'])->name('storage.test');
            });

            Route::middleware('permission:backup.restore_database|backup.restore_files|backup.restore_full|backup.manage')->group(function (): void {
                Route::get('/restore', [RestoreController::class, 'index'])->name('restore.index');
                Route::get('/restore/{backupRecord}', [RestoreController::class, 'show'])
                    ->whereNumber('backupRecord')
                    ->name('restore.show');
                Route::post('/restore/{backupRecord}/otorisasi', [RestoreController::class, 'authorizeRestore'])
                    ->whereNumber('backupRecord')
                    ->name('restore.authorize');
                Route::get('/restore/{backupRecord}/konfirmasi', [RestoreController::class, 'confirm'])
                    ->whereNumber('backupRecord')
                    ->name('restore.confirm');
                Route::post('/restore/{backupRecord}/eksekusi', [RestoreController::class, 'execute'])
                    ->whereNumber('backupRecord')
                    ->name('restore.execute');
            });
        });
};

Route::middleware(['auth', 'role:superadmin|admin_lsp|direktur'])
    ->group(function () use ($registerBackupRoutes): void {
        $registerBackupRoutes('admin/backup-restore', 'admin.backup-restore.');
        $registerBackupRoutes('admin/backup', 'admin.backup.');
    });
