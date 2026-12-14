<?php

use App\Modules\Registration\Http\Controllers\Apl01AdminController;
use App\Modules\Registration\Http\Controllers\Apl01RequirementController;
use App\Modules\Registration\Http\Controllers\Apl02AdminController;
use App\Modules\Registration\Http\Controllers\AsesiApl01Controller;
use App\Modules\Registration\Http\Controllers\AsesiApl02Controller;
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
        Route::patch('/{registration}/administrasi', [RegistrationAdminController::class, 'verifyAdministration'])
            ->whereNumber('registration')
            ->name('administration');
    });

/*
|--------------------------------------------------------------------------
| APL-01 routes (Sprint 12)
|--------------------------------------------------------------------------
|
| Halaman Asesi menggunakan role:asesi, binding pendaftaran, dan policy
| Apl01FormPolicy. Halaman admin memakai permission ditambah DataScope
| sehingga Admin Mitra/TUK tidak dapat membuka formulir di luar wilayahnya.
|
*/

Route::middleware(['auth', 'role:asesi'])
    ->prefix('asesi/pendaftaran/{registration}/apl01')
    ->name('apl01.my.')
    ->group(function (): void {
        Route::get('/', [AsesiApl01Controller::class, 'show'])
            ->whereNumber('registration')
            ->name('show');
        Route::post('/', [AsesiApl01Controller::class, 'store'])
            ->whereNumber('registration')
            ->name('store');
        Route::get('/isi', [AsesiApl01Controller::class, 'edit'])
            ->whereNumber('registration')
            ->name('edit');
        Route::put('/', [AsesiApl01Controller::class, 'update'])
            ->whereNumber('registration')
            ->name('update');
        Route::post('/ajukan', [AsesiApl01Controller::class, 'submit'])
            ->whereNumber('registration')
            ->name('submit');
        Route::get('/pratinjau', [AsesiApl01Controller::class, 'preview'])
            ->whereNumber('registration')
            ->name('preview');
        Route::get('/pdf', [AsesiApl01Controller::class, 'pdf'])
            ->whereNumber('registration')
            ->name('pdf');

        Route::post('/dokumen', [AsesiApl01Controller::class, 'storeDocument'])
            ->whereNumber('registration')
            ->name('documents.store');
        Route::delete('/dokumen/{document}', [AsesiApl01Controller::class, 'destroyDocument'])
            ->whereNumber('registration')
            ->whereNumber('document')
            ->name('documents.destroy');
        Route::get('/dokumen/{document}/pratinjau', [AsesiApl01Controller::class, 'previewDocument'])
            ->whereNumber('registration')
            ->whereNumber('document')
            ->name('documents.preview');
        Route::get('/dokumen/{document}/unduh', [AsesiApl01Controller::class, 'downloadDocument'])
            ->whereNumber('registration')
            ->whereNumber('document')
            ->name('documents.download');
    });

Route::middleware(['auth', 'permission:apl01.manage_requirements'])
    ->prefix('apl01/persyaratan')
    ->name('apl01.requirements.')
    ->group(function (): void {
        Route::get('/', [Apl01RequirementController::class, 'index'])->name('index');
        Route::post('/', [Apl01RequirementController::class, 'store'])->name('store');
        Route::put('/{requirement}', [Apl01RequirementController::class, 'update'])
            ->whereNumber('requirement')
            ->name('update');
        Route::delete('/{requirement}', [Apl01RequirementController::class, 'destroy'])
            ->whereNumber('requirement')
            ->name('destroy');
    });

Route::middleware(['auth', 'permission:apl01.view'])
    ->prefix('apl01')
    ->name('apl01.')
    ->group(function (): void {
        Route::get('/', [Apl01AdminController::class, 'index'])->name('index');
        Route::get('/{apl01Form}/pdf', [Apl01AdminController::class, 'pdf'])
            ->whereNumber('apl01Form')
            ->name('pdf');
        Route::get('/{apl01Form}/dokumen/{document}/pratinjau', [Apl01AdminController::class, 'previewDocument'])
            ->whereNumber('apl01Form')
            ->whereNumber('document')
            ->name('documents.preview');
        Route::get('/{apl01Form}/dokumen/{document}/unduh', [Apl01AdminController::class, 'downloadDocument'])
            ->whereNumber('apl01Form')
            ->whereNumber('document')
            ->name('documents.download');
        Route::get('/{apl01Form}', [Apl01AdminController::class, 'show'])
            ->whereNumber('apl01Form')
            ->name('show');
    });

Route::middleware(['auth', 'permission:apl01.verify'])
    ->prefix('apl01')
    ->name('apl01.')
    ->group(function (): void {
        Route::patch('/{apl01Form}/status', [Apl01AdminController::class, 'transition'])
            ->whereNumber('apl01Form')
            ->name('status');
        Route::patch('/{apl01Form}/dokumen/{document}/verifikasi', [Apl01AdminController::class, 'verifyDocument'])
            ->whereNumber('apl01Form')
            ->whereNumber('document')
            ->name('documents.verify');
    });

/*
|--------------------------------------------------------------------------
| APL-02 routes (Sprint 13)
|--------------------------------------------------------------------------
|
| APL-02 adalah asesmen mandiri. Asesi hanya dapat mengakses formulir milik
| pendaftarannya sendiri melalui policy + DataScope. Admin LSP memeriksa
| kelengkapan administratif dan tidak menetapkan keputusan kompetensi final.
|
*/

Route::middleware(['auth', 'role:asesi'])
    ->prefix('asesi/apl02')
    ->name('apl02.my.')
    ->group(function (): void {
        Route::get('/', [AsesiApl02Controller::class, 'index'])->name('index');
    });

Route::middleware(['auth', 'role:asesi'])
    ->prefix('asesi/pendaftaran/{registration}/apl02')
    ->name('apl02.my.')
    ->group(function (): void {
        Route::get('/', [AsesiApl02Controller::class, 'show'])
            ->whereNumber('registration')
            ->name('show');
        Route::post('/', [AsesiApl02Controller::class, 'store'])
            ->whereNumber('registration')
            ->name('store');
        Route::get('/isi', [AsesiApl02Controller::class, 'edit'])
            ->whereNumber('registration')
            ->name('edit');
        Route::put('/', [AsesiApl02Controller::class, 'update'])
            ->whereNumber('registration')
            ->name('update');
        Route::post('/ajukan', [AsesiApl02Controller::class, 'submit'])
            ->whereNumber('registration')
            ->name('submit');
        Route::get('/pratinjau', [AsesiApl02Controller::class, 'preview'])
            ->whereNumber('registration')
            ->name('preview');
        Route::get('/pdf', [AsesiApl02Controller::class, 'pdf'])
            ->whereNumber('registration')
            ->name('pdf');

        Route::post('/jawaban/{answer}/bukti', [AsesiApl02Controller::class, 'storeEvidence'])
            ->whereNumber('registration')
            ->whereNumber('answer')
            ->name('evidence.store');
        Route::delete('/jawaban/{answer}/bukti/{attachment}', [AsesiApl02Controller::class, 'destroyEvidence'])
            ->whereNumber('registration')
            ->whereNumber('answer')
            ->whereNumber('attachment')
            ->name('evidence.destroy');
        Route::get('/bukti/{attachment}/pratinjau', [AsesiApl02Controller::class, 'previewEvidence'])
            ->whereNumber('registration')
            ->whereNumber('attachment')
            ->name('evidence.preview');
        Route::get('/bukti/{attachment}/unduh', [AsesiApl02Controller::class, 'downloadEvidence'])
            ->whereNumber('registration')
            ->whereNumber('attachment')
            ->name('evidence.download');
    });

Route::middleware(['auth', 'permission:apl02.view'])
    ->prefix('apl02')
    ->name('apl02.')
    ->group(function (): void {
        Route::get('/', [Apl02AdminController::class, 'index'])->name('index');
        Route::get('/{apl02Form}/pdf', [Apl02AdminController::class, 'pdf'])
            ->whereNumber('apl02Form')
            ->name('pdf');
        Route::get('/{apl02Form}/bukti/{attachment}/pratinjau', [Apl02AdminController::class, 'previewEvidence'])
            ->whereNumber('apl02Form')
            ->whereNumber('attachment')
            ->name('evidence.preview');
        Route::get('/{apl02Form}/bukti/{attachment}/unduh', [Apl02AdminController::class, 'downloadEvidence'])
            ->whereNumber('apl02Form')
            ->whereNumber('attachment')
            ->name('evidence.download');
        Route::get('/{apl02Form}', [Apl02AdminController::class, 'show'])
            ->whereNumber('apl02Form')
            ->name('show');
    });

Route::middleware(['auth', 'permission:apl02.review'])
    ->prefix('apl02')
    ->name('apl02.')
    ->group(function (): void {
        Route::patch('/{apl02Form}/status', [Apl02AdminController::class, 'transition'])
            ->whereNumber('apl02Form')
            ->name('status');
    });
