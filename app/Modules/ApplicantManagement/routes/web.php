<?php

use App\Modules\ApplicantManagement\Http\Controllers\ApplicantRegistrationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Applicant registration routes (Sprint 11)
|--------------------------------------------------------------------------
|
| Registrasi akun terbuka untuk publik dengan rate limiting. Setelah login,
| portal profil Asesi (/asesi/profil) dikelola oleh modul Applicants pada
| Sprint 11A dengan protokol perubahan identitas.
|
*/

Route::middleware(['guest', 'throttle:6,1'])->group(function (): void {
    Route::get('/daftar', [ApplicantRegistrationController::class, 'create'])
        ->name('applicant.register');
    Route::post('/daftar', [ApplicantRegistrationController::class, 'store'])
        ->name('applicant.register.store');
});
