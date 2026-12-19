<?php

use App\Modules\Notifications\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Pusat Notifikasi (Sprint 21)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])
    ->prefix('notifications')
    ->name('notifications.')
    ->group(function (): void {
        Route::get('/', [NotificationController::class, 'index'])
            ->middleware('permission:notifications.view')->name('index');
        Route::get('/preferences', [NotificationController::class, 'preferences'])
            ->middleware('permission:notifications.preferences')->name('preferences.edit');
        Route::put('/preferences', [NotificationController::class, 'updatePreferences'])
            ->middleware('permission:notifications.preferences')->name('preferences.update');
        Route::post('/read-all', [NotificationController::class, 'readAll'])
            ->middleware('permission:notifications.view')->name('read-all');
        Route::post('/{notification}/read', [NotificationController::class, 'read'])
            ->whereNumber('notification')->middleware('permission:notifications.view')->name('read');
    });
