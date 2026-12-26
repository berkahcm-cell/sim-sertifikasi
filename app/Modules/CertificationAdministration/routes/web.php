<?php

use App\Modules\CertificationAdministration\Http\Controllers\AssessmentFormController;
use App\Modules\CertificationAdministration\Http\Controllers\AssignmentLetterController;
use App\Modules\CertificationAdministration\Http\Controllers\AttendanceController;
use App\Modules\CertificationAdministration\Http\Controllers\DashboardController;
use App\Modules\CertificationAdministration\Http\Controllers\DecisionController;
use App\Modules\CertificationAdministration\Http\Controllers\DocumentController;
use App\Modules\CertificationAdministration\Http\Controllers\MinuteController;
use App\Modules\CertificationAdministration\Http\Controllers\PreparationDocumentController;
use App\Modules\CertificationAdministration\Http\Controllers\PrintHistoryController;
use App\Modules\CertificationAdministration\Http\Controllers\RecommendationController;
use App\Modules\CertificationAdministration\Http\Controllers\ResultController;
use App\Modules\CertificationAdministration\Http\Controllers\TemplateController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Administrasi asesmen dan cetak dokumen (Sprint 22 addendum)
|--------------------------------------------------------------------------
|
| Seluruh endpoint berada di balik autentikasi, role internal, izin katalog
| `assessment-admin.*`, policy, dan scoping AssessmentAdminScopeService.
| Modul hanya membaca data Sprint 15-19 dan menyimpan template, penomoran,
| registri dokumen, berita acara, serta riwayat cetak.
|
*/

$anyMinute = 'permission:assessment-admin.minutes.create|assessment-admin.minutes.review|assessment-admin.minutes.finalize|assessment-admin.minutes.print';

Route::middleware(['auth', 'role:superadmin|admin_lsp|admin_tuk|asesor'])
    ->prefix('admin/administrasi-asesmen')
    ->name('admin.assessment-admin.')
    ->group(function () use ($anyMinute): void {
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('permission:assessment-admin.dashboard.view')
            ->name('dashboard');

        // Registri dokumen, rekap, dan riwayat cetak.
        Route::middleware('permission:assessment-admin.document-history.view')->group(function (): void {
            Route::get('/administrasi', [DocumentController::class, 'index'])->name('documents.index');
            Route::get('/administrasi/{document}', [DocumentController::class, 'show'])->whereNumber('document')->name('documents.show');
            Route::get('/rekap-dokumen', [DocumentController::class, 'recap'])->name('documents.recap');
            Route::get('/riwayat-cetak', [PrintHistoryController::class, 'index'])->name('print-history.index');
        });

        // Daftar hadir asesi.
        Route::prefix('daftar-hadir-asesi')->name('attendance.applicant.')->group(function (): void {
            Route::get('/', [AttendanceController::class, 'applicantIndex'])
                ->middleware('permission:assessment-admin.attendance.applicant.view')
                ->name('index');
            Route::get('/{schedule}', [AttendanceController::class, 'applicantShow'])
                ->whereNumber('schedule')
                ->middleware('permission:assessment-admin.attendance.applicant.view')
                ->name('show');
            Route::get('/{schedule}/cetak', [AttendanceController::class, 'applicantPrint'])
                ->whereNumber('schedule')
                ->middleware('permission:assessment-admin.attendance.applicant.print')
                ->name('print');
            Route::get('/{schedule}/pdf', [AttendanceController::class, 'applicantPdf'])
                ->whereNumber('schedule')
                ->middleware('permission:assessment-admin.attendance.applicant.print')
                ->name('pdf');
            Route::get('/{schedule}/docx', [AttendanceController::class, 'applicantDocx'])
                ->whereNumber('schedule')
                ->middleware('permission:assessment-admin.attendance.applicant.print')
                ->name('docx');
        });

        // Daftar hadir asesor.
        Route::prefix('daftar-hadir-asesor')->name('attendance.assessor.')->group(function (): void {
            Route::get('/', [AttendanceController::class, 'assessorIndex'])
                ->middleware('permission:assessment-admin.attendance.assessor.view')
                ->name('index');
            Route::get('/{schedule}', [AttendanceController::class, 'assessorShow'])
                ->whereNumber('schedule')
                ->middleware('permission:assessment-admin.attendance.assessor.view')
                ->name('show');
            Route::get('/{schedule}/cetak', [AttendanceController::class, 'assessorPrint'])
                ->whereNumber('schedule')
                ->middleware('permission:assessment-admin.attendance.assessor.print')
                ->name('print');
            Route::get('/{schedule}/pdf', [AttendanceController::class, 'assessorPdf'])
                ->whereNumber('schedule')
                ->middleware('permission:assessment-admin.attendance.assessor.print')
                ->name('pdf');
            Route::get('/{schedule}/docx', [AttendanceController::class, 'assessorDocx'])
                ->whereNumber('schedule')
                ->middleware('permission:assessment-admin.attendance.assessor.print')
                ->name('docx');
        });

        // Surat tugas asesor.
        Route::prefix('surat-tugas-asesor')->name('assignment-letters.')->group(function (): void {
            Route::get('/', [AssignmentLetterController::class, 'index'])
                ->middleware('permission:assessment-admin.assignment-letter.view')
                ->name('index');
            Route::get('/{assignment}', [AssignmentLetterController::class, 'show'])
                ->whereNumber('assignment')
                ->middleware('permission:assessment-admin.assignment-letter.view')
                ->name('show');
            Route::get('/{assignment}/cetak', [AssignmentLetterController::class, 'print'])
                ->whereNumber('assignment')
                ->middleware('permission:assessment-admin.assignment-letter.print')
                ->name('print');
            Route::get('/{assignment}/pdf', [AssignmentLetterController::class, 'pdf'])
                ->whereNumber('assignment')
                ->middleware('permission:assessment-admin.assignment-letter.print')
                ->name('pdf');
            Route::get('/{assignment}/docx', [AssignmentLetterController::class, 'docx'])
                ->whereNumber('assignment')
                ->middleware('permission:assessment-admin.assignment-letter.print')
                ->name('docx');
        });

        // Dokumen persiapan asesmen.
        Route::prefix('dokumen-persiapan')->name('preparation.')->group(function (): void {
            Route::get('/', [PreparationDocumentController::class, 'index'])
                ->middleware('permission:assessment-admin.preparation-documents.view')
                ->name('index');
            Route::get('/{schedule}', [PreparationDocumentController::class, 'show'])
                ->whereNumber('schedule')
                ->middleware('permission:assessment-admin.preparation-documents.view')
                ->name('show');
            Route::get('/{schedule}/cetak', [PreparationDocumentController::class, 'print'])
                ->whereNumber('schedule')
                ->middleware('permission:assessment-admin.preparation-documents.print')
                ->name('print');
            Route::get('/{schedule}/pdf', [PreparationDocumentController::class, 'pdf'])
                ->whereNumber('schedule')
                ->middleware('permission:assessment-admin.preparation-documents.print')
                ->name('pdf');
            Route::get('/{schedule}/docx', [PreparationDocumentController::class, 'docx'])
                ->whereNumber('schedule')
                ->middleware('permission:assessment-admin.preparation-documents.print')
                ->name('docx');
        });

        // Formulir pelaksanaan asesmen (11 jenis dari snapshot instrumen).
        Route::prefix('formulir-pelaksanaan')->name('forms.')->group(function (): void {
            Route::get('/', [AssessmentFormController::class, 'index'])
                ->middleware('permission:assessment-admin.forms.view')
                ->name('index');
            Route::get('/{item}', [AssessmentFormController::class, 'show'])
                ->whereNumber('item')
                ->middleware('permission:assessment-admin.forms.view')
                ->name('show');
            Route::get('/{item}/cetak', [AssessmentFormController::class, 'print'])
                ->whereNumber('item')
                ->middleware('permission:assessment-admin.forms.print')
                ->name('print');
            Route::get('/{item}/pdf', [AssessmentFormController::class, 'pdf'])
                ->whereNumber('item')
                ->middleware('permission:assessment-admin.forms.print')
                ->name('pdf');
            Route::get('/{item}/docx', [AssessmentFormController::class, 'docx'])
                ->whereNumber('item')
                ->middleware('permission:assessment-admin.forms.print')
                ->name('docx');
        });

        // Berita acara asesmen.
        Route::prefix('berita-acara')->name('minutes.')->group(function () use ($anyMinute): void {
            Route::get('/', [MinuteController::class, 'index'])->middleware($anyMinute)->name('index');
            Route::get('/buat', [MinuteController::class, 'create'])
                ->middleware('permission:assessment-admin.minutes.create')
                ->name('create');
            Route::post('/', [MinuteController::class, 'store'])
                ->middleware('permission:assessment-admin.minutes.create')
                ->name('store');
            Route::get('/{minute}', [MinuteController::class, 'show'])->whereNumber('minute')->middleware($anyMinute)->name('show');
            Route::get('/{minute}/pratinjau', [MinuteController::class, 'preview'])->whereNumber('minute')->middleware($anyMinute)->name('preview');
            Route::get('/{minute}/cetak', [MinuteController::class, 'print'])
                ->whereNumber('minute')
                ->middleware('permission:assessment-admin.minutes.print')
                ->name('print');
            Route::get('/{minute}/pdf', [MinuteController::class, 'pdf'])
                ->whereNumber('minute')
                ->middleware('permission:assessment-admin.minutes.print')
                ->name('pdf');
            Route::get('/{minute}/docx', [MinuteController::class, 'docx'])
                ->whereNumber('minute')
                ->middleware('permission:assessment-admin.minutes.print')
                ->name('docx');
            Route::post('/{minute}/review', [MinuteController::class, 'review'])
                ->whereNumber('minute')
                ->middleware('permission:assessment-admin.minutes.review')
                ->name('review');
            Route::post('/{minute}/finalize', [MinuteController::class, 'finalize'])
                ->whereNumber('minute')
                ->middleware('permission:assessment-admin.minutes.finalize')
                ->name('finalize');
            Route::post('/{minute}/revisi', [MinuteController::class, 'revise'])
                ->whereNumber('minute')
                ->middleware('permission:assessment-admin.minutes.finalize')
                ->name('revise');
            Route::post('/{minute}/arsip', [MinuteController::class, 'archive'])
                ->whereNumber('minute')
                ->middleware('permission:assessment-admin.minutes.finalize')
                ->name('archive');
        });

        // Hasil asesmen individu dan rekap.
        Route::prefix('hasil-asesmen')->name('results.')->group(function (): void {
            Route::get('/', [ResultController::class, 'index'])
                ->middleware('permission:assessment-admin.results.view')
                ->name('index');
            Route::get('/rekap', [ResultController::class, 'recap'])
                ->middleware('permission:assessment-admin.results.view')
                ->name('recap');
            Route::get('/rekap/cetak', [ResultController::class, 'recapPrint'])
                ->middleware('permission:assessment-admin.results.print')
                ->name('recap-print');
            Route::get('/rekap/pdf', [ResultController::class, 'recapPdf'])
                ->middleware('permission:assessment-admin.results.print')
                ->name('recap-pdf');
            Route::get('/rekap/docx', [ResultController::class, 'recapDocx'])
                ->middleware('permission:assessment-admin.results.print')
                ->name('recap-docx');
            Route::get('/{result}', [ResultController::class, 'show'])
                ->whereNumber('result')
                ->middleware('permission:assessment-admin.results.view')
                ->name('show');
            Route::get('/{result}/cetak', [ResultController::class, 'print'])
                ->whereNumber('result')
                ->middleware('permission:assessment-admin.results.print')
                ->name('print');
            Route::get('/{result}/pdf', [ResultController::class, 'pdf'])
                ->whereNumber('result')
                ->middleware('permission:assessment-admin.results.print')
                ->name('pdf');
            Route::get('/{result}/docx', [ResultController::class, 'docx'])
                ->whereNumber('result')
                ->middleware('permission:assessment-admin.results.print')
                ->name('docx');
        });

        // Rekomendasi asesor (hanya hasil terajukan resmi).
        Route::prefix('rekomendasi-asesor')->name('recommendations.')->group(function (): void {
            Route::get('/', [RecommendationController::class, 'index'])
                ->middleware('permission:assessment-admin.recommendations.view')
                ->name('index');
            Route::get('/{result}', [RecommendationController::class, 'show'])
                ->whereNumber('result')
                ->middleware('permission:assessment-admin.recommendations.view')
                ->name('show');
            Route::get('/{result}/cetak', [RecommendationController::class, 'print'])
                ->whereNumber('result')
                ->middleware('permission:assessment-admin.recommendations.print')
                ->name('print');
            Route::get('/{result}/pdf', [RecommendationController::class, 'pdf'])
                ->whereNumber('result')
                ->middleware('permission:assessment-admin.recommendations.print')
                ->name('pdf');
            Route::get('/{result}/docx', [RecommendationController::class, 'docx'])
                ->whereNumber('result')
                ->middleware('permission:assessment-admin.recommendations.print')
                ->name('docx');
        });

        // Keputusan sertifikasi (hanya final dan diratifikasi).
        Route::prefix('keputusan-sertifikasi')->name('decisions.')->group(function (): void {
            Route::get('/', [DecisionController::class, 'index'])
                ->middleware('permission:assessment-admin.decisions.view')
                ->name('index');
            Route::get('/{decision}', [DecisionController::class, 'show'])
                ->whereNumber('decision')
                ->middleware('permission:assessment-admin.decisions.view')
                ->name('show');
            Route::get('/{decision}/cetak', [DecisionController::class, 'print'])
                ->whereNumber('decision')
                ->middleware('permission:assessment-admin.decisions.print')
                ->name('print');
            Route::get('/{decision}/pdf', [DecisionController::class, 'pdf'])
                ->whereNumber('decision')
                ->middleware('permission:assessment-admin.decisions.print')
                ->name('pdf');
            Route::get('/{decision}/docx', [DecisionController::class, 'docx'])
                ->whereNumber('decision')
                ->middleware('permission:assessment-admin.decisions.print')
                ->name('docx');
        });

        // Template dan konfigurasi penomoran dokumen.
        Route::middleware('permission:assessment-admin.templates.manage')->group(function (): void {
            Route::get('/template', [TemplateController::class, 'index'])->name('templates.index');
            Route::get('/template/buat', [TemplateController::class, 'create'])->name('templates.create');
            Route::post('/template', [TemplateController::class, 'store'])->name('templates.store');
            Route::get('/template/{template}/ubah', [TemplateController::class, 'edit'])->whereNumber('template')->name('templates.edit');
            Route::put('/template/{template}', [TemplateController::class, 'update'])->whereNumber('template')->name('templates.update');
            Route::post('/template/{template}/logo', [TemplateController::class, 'logo'])->whereNumber('template')->name('templates.logo');
            Route::post('/template/{template}/aktifkan', [TemplateController::class, 'activate'])->whereNumber('template')->name('templates.activate');
            Route::post('/template/{template}/nonaktifkan', [TemplateController::class, 'deactivate'])->whereNumber('template')->name('templates.deactivate');
            Route::get('/template/{template}/pratinjau', [TemplateController::class, 'preview'])->whereNumber('template')->name('templates.preview');

            Route::get('/penomoran', [TemplateController::class, 'numberingEdit'])->name('numbering.edit');
            Route::put('/penomoran', [TemplateController::class, 'numberingUpdate'])->name('numbering.update');
        });
    });
