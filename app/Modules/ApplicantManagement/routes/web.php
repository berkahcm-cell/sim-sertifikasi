<?php

use App\Modules\ApplicantManagement\Http\Controllers\ApplicantProfileController;
use App\Modules\ApplicantManagement\Http\Controllers\ApplicantRegistrationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Applicant management routes (Sprint 11)
|--------------------------------------------------------------------------
|
| Registrasi akun terbuka untuk publik dengan rate limiting. Setelah login,
| Asesi hanya dapat mengelola profilnya sendiri. Policy dan DataScope tetap
| memeriksa kepemilikan record di backend.
|
*/

Route::middleware(['guest', 'throttle:6,1'])->group(function (): void {
    Route::get('/daftar', [ApplicantRegistrationController::class, 'create'])
        ->name('applicant.register');
    Route::post('/daftar', [ApplicantRegistrationController::class, 'store'])
        ->name('applicant.register.store');
});

Route::middleware(['auth', 'role:asesi'])->group(function (): void {
    Route::get('/asesi/profil', [ApplicantProfileController::class, 'edit'])
        ->name('applicant.profile.edit');
    Route::put('/asesi/profil', [ApplicantProfileController::class, 'update'])
        ->name('applicant.profile.update');
});
