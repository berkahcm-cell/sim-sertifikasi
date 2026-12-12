<?php

use App\Modules\Registration\Http\Controllers\MyRegistrationController;
use App\Modules\Registration\Http\Controllers\RegistrationAdminController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Registration routes (Sprint 11)
|--------------------------------------------------------------------------
|
| Halaman Asesi selalu memakai role:asesi dan memeriksa kepemilikan record
| melalui RegistrationPolicy. Halaman admin memakai permission middleware,
| sedangkan DataScope membatasi query per Mitra/TUK/login user.
|
*/

Route::middleware(['auth', 'role:asesi'])
    ->prefix('asesi/pendaftaran')
    ->name('registrations.my.')
    ->group(function (): void {
        Route::get('/', [MyRegistrationController::class, 'index'])->name('index');
        Route::get('/baru', [MyRegistrationController::class, 'create'])->name('create');
        Route::post('/', [MyRegistrationController::class, 'store'])->name('store');

        Route::get('/{registration}', [MyRegistrationController::class, 'show'])
            ->whereNumber('registration')
            ->name('show');
        Route::get('/{registration}/edit', [MyRegistrationController::class, 'edit'])
            ->whereNumber('registration')
            ->name('edit');
        Route::put('/{registration}', [MyRegistrationController::class, 'update'])
            ->whereNumber('registration')
            ->name('update');
        Route::post('/{registration}/submit', [MyRegistrationController::class, 'submit'])
            ->whereNumber('registration')
            ->name('submit');
        Route::post('/{registration}/withdraw', [MyRegistrationController::class, 'withdraw'])
            ->whereNumber('registration')
            ->name('withdraw');
        Route::get('/{registration}/bukti', [MyRegistrationController::class, 'proof'])
            ->whereNumber('registration')
            ->name('proof');
    });

Route::middleware(['auth', 'permission:registrations.view'])
    ->prefix('pendaftaran')
    ->name('registrations.')
    ->group(function (): void {
        Route::get('/', [RegistrationAdminController::class, 'index'])->name('index');
        Route::get('/{registration}', [RegistrationAdminController::class, 'show'])
            ->whereNumber('registration')
            ->name('show');
    });

Route::middleware(['auth', 'permission:registrations.verify'])
    ->prefix('pendaftaran')
    ->name('registrations.')
    ->group(function (): void {
        Route::patch('/{registration}/status', [RegistrationAdminController::class, 'transition'])
            ->whereNumber('registration')
            ->name('status');
    });
