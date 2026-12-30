<?php

use App\Modules\UserManagement\Http\Controllers\AssessorController;
use App\Modules\UserManagement\Http\Controllers\AssessorImportController;
use App\Modules\UserManagement\Http\Controllers\AssessorDocumentController;
use App\Modules\UserManagement\Http\Controllers\AssessorQualificationController;
use App\Modules\UserManagement\Http\Controllers\AssessorRegistrationVerificationController;
use App\Modules\UserManagement\Http\Controllers\AssessorSchemeController;
use App\Modules\UserManagement\Http\Controllers\Auth\AccountActivationController;
use App\Modules\UserManagement\Http\Controllers\Public\AssessorRegistrationController;
use App\Modules\UserManagement\Http\Controllers\Auth\ForgotPasswordController;
use App\Modules\UserManagement\Http\Controllers\Auth\LoginController;
use App\Modules\UserManagement\Http\Controllers\Auth\ResetPasswordController;
use App\Modules\UserManagement\Http\Controllers\PermissionController;
use App\Modules\UserManagement\Http\Controllers\ProfileController;
use App\Modules\UserManagement\Http\Controllers\RoleController;
use App\Modules\UserManagement\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| User management routes
|--------------------------------------------------------------------------
|
| Authentication routes are available to guests. Administrative routes use
| granular permission middleware from Sprint 04 onward, while policies and
| data scopes protect the underlying records.
|
*/

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'show'])
        ->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'send'])
        ->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'show'])
        ->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])
        ->name('password.store');

    Route::get('/account/activation/{token}', [AccountActivationController::class, 'show'])
        ->middleware('throttle:account-activation')
        ->name('account.activation.show');
    Route::post('/account/activation/{token}', [AccountActivationController::class, 'store'])
        ->middleware('throttle:account-activation')
        ->name('account.activation.store');
});

/*
|--------------------------------------------------------------------------
| Pendaftaran akun Asesor publik
|--------------------------------------------------------------------------
|
| Hanya membuat akun dengan role `asesor` setelah verifikasi email. Route
| publik dilindungi rate limiter, honeypot, dan validasi backend.
|
*/
Route::prefix('register/asesor')->name('register.asesor')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/', [AssessorRegistrationController::class, 'show'])->name('.form');
        Route::post('/', [AssessorRegistrationController::class, 'store'])
            ->middleware('throttle:asesor-registration')
            ->name('.store');
    });

    Route::get('/verifikasi/{registration}', [AssessorRegistrationController::class, 'showVerify'])
        ->middleware('signed')
        ->name('.verify');
    Route::post('/verifikasi/{registration}', [AssessorRegistrationController::class, 'verify'])
        ->middleware('signed')
        ->name('.verify.confirm');
    Route::get('/status/{registration?}', [AssessorRegistrationController::class, 'status'])
        ->name('.status');
});

/*
|--------------------------------------------------------------------------
| Verifikasi pendaftaran akun Asesor (Superadmin, Admin LSP, Admin TUK)
|--------------------------------------------------------------------------
|
| Meninjau permintaan registrasi akun asesor publik, memverifikasi manual,
| mengirim ulang email verifikasi, atau menolak permintaan.
|
*/
Route::prefix('admin/verifikasi-pendaftaran-asesor')
    ->name('assessor-registrations.')
    ->middleware(['auth'])
    ->group(function (): void {
        Route::middleware('permission:assessor_registrations.view')->group(function (): void {
            Route::get('/', [AssessorRegistrationVerificationController::class, 'index'])->name('index');
            Route::get('/{registration}', [AssessorRegistrationVerificationController::class, 'show'])
                ->whereNumber('registration')
                ->name('show');
        });

        Route::middleware('permission:assessor_registrations.verify')->group(function (): void {
            Route::post('/{registration}/verifikasi', [AssessorRegistrationVerificationController::class, 'verify'])
                ->whereNumber('registration')
                ->name('verify');
        });

        Route::middleware('permission:assessor_registrations.resend')->group(function (): void {
            Route::post('/{registration}/kirim-ulang', [AssessorRegistrationVerificationController::class, 'resend'])
                ->whereNumber('registration')
                ->name('resend');
        });

        Route::middleware('permission:assessor_registrations.reject')->group(function (): void {
            Route::post('/{registration}/tolak', [AssessorRegistrationVerificationController::class, 'reject'])
                ->whereNumber('registration')
                ->name('reject');
        });
    });

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update');
    Route::get('/profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');
});

Route::middleware(['auth', 'permission:users.create'])->group(function (): void {
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
});

Route::middleware(['auth', 'permission:users.view'])->group(function (): void {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/photo', [UserController::class, 'photo'])->name('users.photo');
});

Route::middleware(['auth', 'permission:users.update'])->group(function (): void {
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])
        ->name('users.status');
});

Route::middleware(['auth', 'permission:roles.create'])->group(function (): void {
    Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
});

Route::middleware(['auth', 'permission:roles.view'])->group(function (): void {
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/{role}', [RoleController::class, 'show'])->name('roles.show');
});

Route::middleware(['auth', 'permission:roles.update'])->group(function (): void {
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::get('/roles/{role}/permissions', [RoleController::class, 'editPermissions'])
        ->name('roles.permissions.edit');
    Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])
        ->name('roles.permissions.update');
});

Route::middleware(['auth', 'permission:roles.delete'])->group(function (): void {
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
});

Route::middleware(['auth', 'permission:permissions.view'])->group(function (): void {
    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
});

/*
|--------------------------------------------------------------------------
| Assessor management routes
|--------------------------------------------------------------------------
|
| Semua route memakai permission middleware. Controller tetap memanggil
| Gate/Policy dan DataScope sehingga ID asesor dari URL tidak dapat
| memperluas akses lintas mitra/TUK.
|
*/

/*
|--------------------------------------------------------------------------
| Import asesor (Sprint 21A)
|--------------------------------------------------------------------------
|
| Didaftarkan sebelum route /assessors/{assessor} agar /assessors/import
| tidak tertangkap sebagai parameter ID asesor.
|
*/
Route::middleware(['auth', 'permission:assessors.create'])->prefix('assessors/import')->name('assessors.import.')->group(function (): void {
    Route::get('/', [AssessorImportController::class, 'index'])->name('index');
    Route::get('/template', [AssessorImportController::class, 'template'])->name('template');
    Route::post('/preview', [AssessorImportController::class, 'preview'])->name('preview');
    Route::post('/mapping', [AssessorImportController::class, 'applyMapping'])->name('mapping');
    Route::post('/confirm', [AssessorImportController::class, 'confirm'])->name('confirm');
    Route::get('/{token}/laporan', [AssessorImportController::class, 'report'])->name('report');
});

Route::middleware(['auth', 'permission:assessors.create'])->group(function (): void {
    Route::get('/assessors/create', [AssessorController::class, 'create'])->name('assessors.create');
    Route::post('/assessors', [AssessorController::class, 'store'])->name('assessors.store');
});

Route::middleware(['auth', 'permission:assessors.view'])->group(function (): void {
    Route::get('/assessors', [AssessorController::class, 'index'])->name('assessors.index');
    Route::get('/assessors/{assessor}', [AssessorController::class, 'show'])->name('assessors.show');
    Route::get('/assessors/{assessor}/activity', [AssessorController::class, 'activity'])->name('assessors.activity');

    Route::get('/assessors/{assessor}/qualifications', [AssessorQualificationController::class, 'index'])
        ->name('assessors.qualifications.index');

    Route::get('/assessors/{assessor}/schemes', [AssessorSchemeController::class, 'index'])
        ->name('assessors.schemes.index');

    Route::get('/assessors/{assessor}/documents', [AssessorDocumentController::class, 'index'])
        ->name('assessors.documents.index');
    Route::get('/assessors/{assessor}/documents/{document}/download', [AssessorDocumentController::class, 'download'])
        ->whereNumber('document')
        ->name('assessors.documents.download');
});

Route::middleware(['auth', 'permission:assessors.update'])->group(function (): void {
    Route::get('/assessors/{assessor}/edit', [AssessorController::class, 'edit'])->name('assessors.edit');
    Route::put('/assessors/{assessor}', [AssessorController::class, 'update'])->name('assessors.update');
});

Route::middleware(['auth', 'permission:assessors.delete'])->group(function (): void {
    Route::delete('/assessors/{assessor}', [AssessorController::class, 'destroy'])->name('assessors.destroy');
});

Route::middleware(['auth', 'permission:assessors.change_status'])->group(function (): void {
    Route::patch('/assessors/{assessor}/status', [AssessorController::class, 'updateStatus'])
        ->name('assessors.status');
});

Route::middleware(['auth', 'permission:assessors.manage_qualifications'])->group(function (): void {
    Route::post('/assessors/{assessor}/qualifications', [AssessorQualificationController::class, 'store'])
        ->name('assessors.qualifications.store');
    Route::put('/assessors/{assessor}/qualifications/{qualification}', [AssessorQualificationController::class, 'update'])
        ->whereNumber('qualification')
        ->name('assessors.qualifications.update');
    Route::delete('/assessors/{assessor}/qualifications/{qualification}', [AssessorQualificationController::class, 'destroy'])
        ->whereNumber('qualification')
        ->name('assessors.qualifications.destroy');
});

Route::middleware(['auth', 'permission:assessors.manage_schemes'])->group(function (): void {
    Route::post('/assessors/{assessor}/schemes', [AssessorSchemeController::class, 'store'])
        ->name('assessors.schemes.store');
    Route::put('/assessors/{assessor}/schemes/{scheme}', [AssessorSchemeController::class, 'update'])
        ->whereNumber('scheme')
        ->name('assessors.schemes.update');
    Route::delete('/assessors/{assessor}/schemes/{scheme}', [AssessorSchemeController::class, 'destroy'])
        ->whereNumber('scheme')
        ->name('assessors.schemes.destroy');
});

Route::middleware(['auth', 'permission:assessors.manage_documents'])->group(function (): void {
    Route::post('/assessors/{assessor}/documents', [AssessorDocumentController::class, 'store'])
        ->name('assessors.documents.store');
    Route::patch('/assessors/{assessor}/documents/{document}/verify', [AssessorDocumentController::class, 'verify'])
        ->whereNumber('document')
        ->name('assessors.documents.verify');
    Route::delete('/assessors/{assessor}/documents/{document}', [AssessorDocumentController::class, 'destroy'])
        ->whereNumber('document')
        ->name('assessors.documents.destroy');
});
