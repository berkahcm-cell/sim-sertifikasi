<?php

use App\Modules\Certificates\Http\Controllers\CertificateController;
use App\Modules\Certificates\Http\Controllers\CertificateDocumentController;
use App\Modules\Certificates\Http\Controllers\CertificateReplacementController;
use App\Modules\Certificates\Http\Controllers\CertificateSettingController;
use App\Modules\Certificates\Http\Controllers\CertificateTemplateController;
use App\Modules\Certificates\Http\Controllers\PublicCertificateVerificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Sertifikat Digital dan Verifikasi Publik (Sprint 20)
|--------------------------------------------------------------------------
|
| Verifikasi publik dibatasi rate limiter per IP dan tidak memerlukan login.
| Seluruh endpoint pengelolaan memerlukan autentikasi, permission, policy,
| dan scoping DataScope. Route statis didefinisikan sebelum parameter
| {certificate} agar tidak tertangkap sebagai ID sertifikat.
|
*/

Route::middleware('throttle:certificate-verification')
    ->group(function (): void {
        Route::get('/verify', [PublicCertificateVerificationController::class, 'index'])
            ->name('verify.index');
        Route::get('/verify/{token}', [PublicCertificateVerificationController::class, 'show'])
            ->where('token', '[A-Za-z0-9_-]+')
            ->name('verify.show');
    });

Route::middleware(['auth'])
    ->prefix('certificates')
    ->name('certificates.')
    ->group(function (): void {
        Route::get('/', [CertificateController::class, 'index'])
            ->middleware('permission:certificates.view')
            ->name('index');
        Route::get('/export', [CertificateController::class, 'export'])
            ->middleware('permission:certificates.export')
            ->name('export');
        Route::get('/eligibility', [CertificateController::class, 'eligibility'])
            ->middleware('permission:certificates.check-eligibility')
            ->name('eligibility');
        Route::get('/issue', [CertificateController::class, 'issueForm'])
            ->middleware('permission:certificates.issue')
            ->name('issue.form');
        Route::post('/issue', [CertificateController::class, 'issue'])
            ->middleware('permission:certificates.issue')
            ->name('issue');

        Route::prefix('templates')
            ->name('templates.')
            ->middleware('permission:certificates.manage-templates')
            ->group(function (): void {
                Route::get('/', [CertificateTemplateController::class, 'index'])->name('index');
                Route::get('/create', [CertificateTemplateController::class, 'create'])->name('create');
                Route::post('/', [CertificateTemplateController::class, 'store'])->name('store');
                Route::get('/{template}/edit', [CertificateTemplateController::class, 'edit'])
                    ->whereNumber('template')->name('edit');
                Route::put('/{template}', [CertificateTemplateController::class, 'update'])
                    ->whereNumber('template')->name('update');
                Route::post('/{template}/activate', [CertificateTemplateController::class, 'activate'])
                    ->whereNumber('template')->name('activate');
                Route::post('/{template}/deactivate', [CertificateTemplateController::class, 'deactivate'])
                    ->whereNumber('template')->name('deactivate');
                Route::post('/{template}/set-default', [CertificateTemplateController::class, 'setDefault'])
                    ->whereNumber('template')->name('set-default');
            });

        Route::get('/settings', [CertificateSettingController::class, 'edit'])
            ->middleware('permission:certificates.manage-settings')
            ->name('settings.edit');
        Route::put('/settings', [CertificateSettingController::class, 'update'])
            ->middleware('permission:certificates.manage-settings')
            ->name('settings.update');

        Route::get('/numbering', [CertificateSettingController::class, 'numbering'])
            ->middleware('permission:certificates.manage-numbering')
            ->name('numbering.edit');
        Route::put('/numbering', [CertificateSettingController::class, 'updateNumbering'])
            ->middleware('permission:certificates.manage-numbering')
            ->name('numbering.update');
        Route::post('/numbering/reset', [CertificateSettingController::class, 'resetNumbering'])
            ->middleware('permission:certificates.manage-numbering')
            ->name('numbering.reset');

        Route::get('/{certificate}', [CertificateController::class, 'show'])
            ->whereNumber('certificate')
            ->middleware('permission:certificates.view')
            ->name('show');
        Route::get('/{certificate}/print', [CertificateDocumentController::class, 'print'])
            ->whereNumber('certificate')
            ->middleware('permission:certificates.print')
            ->name('print');
        Route::get('/{certificate}/download', [CertificateDocumentController::class, 'download'])
            ->whereNumber('certificate')
            ->middleware('permission:certificates.download')
            ->name('download');
        Route::get('/{certificate}/history', [CertificateController::class, 'history'])
            ->whereNumber('certificate')
            ->middleware('permission:certificates.view-history')
            ->name('history');
        Route::post('/{certificate}/activate', [CertificateController::class, 'activate'])
            ->whereNumber('certificate')
            ->middleware('permission:certificates.activate')
            ->name('activate');
        Route::post('/{certificate}/suspend', [CertificateController::class, 'suspend'])
            ->whereNumber('certificate')
            ->middleware('permission:certificates.suspend')
            ->name('suspend');
        Route::post('/{certificate}/reactivate', [CertificateController::class, 'reactivate'])
            ->whereNumber('certificate')
            ->middleware('permission:certificates.reactivate')
            ->name('reactivate');
        Route::post('/{certificate}/revoke', [CertificateController::class, 'revoke'])
            ->whereNumber('certificate')
            ->middleware('permission:certificates.revoke')
            ->name('revoke');

        Route::post('/{certificate}/replacement', [CertificateReplacementController::class, 'store'])
            ->whereNumber('certificate')
            ->middleware('permission:certificates.request-replacement')
            ->name('replacements.store');
        Route::post('/{certificate}/replacement/{replacement}/approve', [CertificateReplacementController::class, 'approve'])
            ->whereNumber(['certificate', 'replacement'])
            ->middleware('permission:certificates.approve-replacement')
            ->name('replacements.approve');
        Route::post('/{certificate}/replacement/{replacement}/reject', [CertificateReplacementController::class, 'reject'])
            ->whereNumber(['certificate', 'replacement'])
            ->middleware('permission:certificates.approve-replacement')
            ->name('replacements.reject');
    });
