<?php

use App\Modules\Applicants\Http\Controllers\Admin\ApplicantController;
use App\Modules\Applicants\Http\Controllers\Admin\ApplicantDocumentController;
use App\Modules\Applicants\Http\Controllers\Admin\ApplicantExportController;
use App\Modules\Applicants\Http\Controllers\Admin\ApplicantIdentityChangeController;
use App\Modules\Applicants\Http\Controllers\Admin\ApplicantImportController;
use App\Modules\Applicants\Http\Controllers\Admin\ApplicantRegistrationVerificationController;
use App\Modules\Applicants\Http\Controllers\Portal\ApplicantPortalController;
use App\Modules\Applicants\Http\Controllers\Public\ApplicantRegistrationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Pendaftaran akun Asesi publik (Sprint 21A)
|--------------------------------------------------------------------------
|
| Hanya membuat akun dengan role `asesi` setelah verifikasi email. Route
| publik dilindungi rate limiter, honeypot, dan validasi backend.
|
*/
Route::prefix('register/asesi')->name('register.asesi')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/', [ApplicantRegistrationController::class, 'show'])->name('.form');
        Route::post('/', [ApplicantRegistrationController::class, 'store'])
            ->middleware('throttle:asesi-registration')
            ->name('.store');
    });

    Route::get('/verifikasi/{registration}', [ApplicantRegistrationController::class, 'showVerify'])
        ->middleware('signed')
        ->name('.verify');
    Route::post('/verifikasi/{registration}', [ApplicantRegistrationController::class, 'verify'])
        ->middleware('signed')
        ->name('.verify.confirm');
    Route::get('/status/{registration?}', [ApplicantRegistrationController::class, 'status'])
        ->name('.status');
});

/*
|--------------------------------------------------------------------------
| Verifikasi pendaftaran akun Asesi (Superadmin, Admin LSP, Admin TUK)
|--------------------------------------------------------------------------
|
| Meninjau permintaan registrasi akun publik, memverifikasi manual,
| mengirim ulang email verifikasi, atau menolak permintaan.
|
*/
Route::prefix('admin/verifikasi-pendaftaran-akun')
    ->name('applicant-registrations.')
    ->middleware(['auth'])
    ->group(function (): void {
        Route::middleware('permission:applicant_registrations.view')->group(function (): void {
            Route::get('/', [ApplicantRegistrationVerificationController::class, 'index'])->name('index');
            Route::get('/{registration}', [ApplicantRegistrationVerificationController::class, 'show'])
                ->whereNumber('registration')
                ->name('show');
        });

        Route::middleware('permission:applicant_registrations.verify')->group(function (): void {
            Route::post('/{registration}/verifikasi', [ApplicantRegistrationVerificationController::class, 'verify'])
                ->whereNumber('registration')
                ->name('verify');
        });

        Route::middleware('permission:applicant_registrations.resend')->group(function (): void {
            Route::post('/{registration}/kirim-ulang', [ApplicantRegistrationVerificationController::class, 'resend'])
                ->whereNumber('registration')
                ->name('resend');
        });

        Route::middleware('permission:applicant_registrations.reject')->group(function (): void {
            Route::post('/{registration}/tolak', [ApplicantRegistrationVerificationController::class, 'reject'])
                ->whereNumber('registration')
                ->name('reject');
        });
    });

/*
|--------------------------------------------------------------------------
| Master data asesi routes (Sprint 11A)
|--------------------------------------------------------------------------
|
| Prefix Admin LSP: /admin/asesi (route names applicants.*).
| Prefix portal Asesi: /asesi/profil (route names applicant.profile.*).
| Setiap route dilindungi auth, permission middleware, Policy, dan DataScope.
|
*/

Route::prefix('admin/asesi')->name('applicants.')->middleware('auth')->group(function (): void {
    Route::middleware('permission:applicants.view')->group(function (): void {
        Route::get('/', [ApplicantController::class, 'index'])->name('index');
        Route::get('/{applicant}', [ApplicantController::class, 'show'])
            ->whereNumber('applicant')
            ->name('show');
        Route::get('/{applicant}/dokumen/{document}/unduh', [ApplicantDocumentController::class, 'download'])
            ->whereNumber(['applicant', 'document'])
            ->name('documents.download');
    });

    Route::middleware('permission:applicants.export')->group(function (): void {
        Route::get('/ekspor', ApplicantExportController::class)->name('export');
    });

    Route::middleware('permission:applicants.import')->group(function (): void {
        Route::get('/impor', [ApplicantImportController::class, 'index'])->name('import.index');
        Route::get('/impor/template', [ApplicantImportController::class, 'template'])->name('import.template');
        Route::post('/impor/pratinjau', [ApplicantImportController::class, 'preview'])->name('import.preview');
        Route::post('/impor/pemetaan', [ApplicantImportController::class, 'applyMapping'])->name('import.mapping');
        Route::post('/impor/konfirmasi', [ApplicantImportController::class, 'confirm'])->name('import.confirm');
        Route::get('/impor/{token}/laporan', [ApplicantImportController::class, 'report'])->name('import.report');
    });

    Route::middleware('permission:applicants.create')->group(function (): void {
        Route::get('/create', [ApplicantController::class, 'create'])->name('create');
        Route::post('/', [ApplicantController::class, 'store'])->name('store');
    });

    Route::middleware('permission:applicants.update')->group(function (): void {
        Route::get('/{applicant}/edit', [ApplicantController::class, 'edit'])
            ->whereNumber('applicant')
            ->name('edit');
        Route::put('/{applicant}', [ApplicantController::class, 'update'])
            ->whereNumber('applicant')
            ->name('update');
        Route::post('/{applicant}/status-aktif', [ApplicantController::class, 'toggleActive'])
            ->whereNumber('applicant')
            ->name('toggle-active');
    });

    Route::middleware('permission:applicants.verify')->group(function (): void {
        Route::post('/{applicant}/verifikasi', [ApplicantController::class, 'verify'])
            ->whereNumber('applicant')
            ->name('verify');
    });

    Route::middleware('permission:applicants.reject_revision')->group(function (): void {
        Route::post('/{applicant}/revisi', [ApplicantController::class, 'rejectRevision'])
            ->whereNumber('applicant')
            ->name('reject-revision');
    });

    Route::middleware('permission:applicants.update_identity')->group(function (): void {
        Route::post('/{applicant}/perubahan-identitas/{changeRequest}', [ApplicantIdentityChangeController::class, 'update'])
            ->whereNumber(['applicant', 'changeRequest'])
            ->name('identity-changes.update');
    });

    Route::middleware('permission:applicants.manage_documents')->group(function (): void {
        Route::post('/{applicant}/dokumen', [ApplicantDocumentController::class, 'store'])
            ->whereNumber('applicant')
            ->name('documents.store');
        Route::post('/{applicant}/dokumen/{document}/arsip', [ApplicantDocumentController::class, 'archive'])
            ->whereNumber(['applicant', 'document'])
            ->name('documents.archive');
        Route::patch('/{applicant}/dokumen/{document}/verifikasi', [ApplicantDocumentController::class, 'verify'])
            ->whereNumber(['applicant', 'document'])
            ->name('documents.verify');
    });
});

Route::prefix('asesi/profil')->name('applicant.profile.')->middleware(['auth', 'role:asesi'])->group(function (): void {
    Route::middleware('permission:applicants.view')->group(function (): void {
        Route::get('/', [ApplicantPortalController::class, 'edit'])->name('edit');
        Route::get('/dokumen/{document}/unduh', [ApplicantPortalController::class, 'downloadDocument'])
            ->whereNumber('document')
            ->name('documents.download');
    });

    Route::middleware('permission:applicants.update')->group(function (): void {
        Route::put('/', [ApplicantPortalController::class, 'update'])->name('update');
        Route::post('/perubahan-identitas', [ApplicantPortalController::class, 'submitIdentityChange'])
            ->name('identity.store');
    });

    Route::middleware('permission:applicants.manage_documents')->group(function (): void {
        Route::post('/dokumen', [ApplicantPortalController::class, 'uploadDocument'])
            ->name('documents.store');
        Route::post('/dokumen/{document}/arsip', [ApplicantPortalController::class, 'archiveDocument'])
            ->whereNumber('document')
            ->name('documents.archive');
    });
});
