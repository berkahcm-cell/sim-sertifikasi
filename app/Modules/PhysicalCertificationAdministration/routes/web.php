<?php

use App\Modules\PhysicalCertificationAdministration\Http\Controllers\ActivityController;
use App\Modules\PhysicalCertificationAdministration\Http\Controllers\ArchiveController;
use App\Modules\PhysicalCertificationAdministration\Http\Controllers\CertificateController;
use App\Modules\PhysicalCertificationAdministration\Http\Controllers\ChecklistController;
use App\Modules\PhysicalCertificationAdministration\Http\Controllers\DashboardController;
use App\Modules\PhysicalCertificationAdministration\Http\Controllers\DocumentationController;
use App\Modules\PhysicalCertificationAdministration\Http\Controllers\DocumentController;
use App\Modules\PhysicalCertificationAdministration\Http\Controllers\NumberingController;
use App\Modules\PhysicalCertificationAdministration\Http\Controllers\PackageController;
use App\Modules\PhysicalCertificationAdministration\Http\Controllers\PrintHistoryController;
use App\Modules\PhysicalCertificationAdministration\Http\Controllers\TemplateController;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Administrasi dan Pelaporan Fisik Sertifikasi
|--------------------------------------------------------------------------
| Hanya superadmin, admin_lsp, dan admin_tuk. Role lain ditolak middleware.
| Setiap aksi dilindungi permission granular, policy, dan scoping TUK.
*/

Route::middleware(['auth', 'role:superadmin|admin_lsp|admin_tuk'])
    ->prefix('admin/administrasi-pelaporan-fisik')
    ->name('admin.physical-admin.')
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('permission:physical-admin.dashboard.view')
            ->name('dashboard');

        Route::get('/kegiatan', [ActivityController::class, 'index'])
            ->middleware('permission:physical-admin.activities.view')
            ->name('activities.index');
        Route::get('/kegiatan/{schedule}', [ActivityController::class, 'show'])
            ->whereNumber('schedule')
            ->middleware('permission:physical-admin.activities.view')
            ->name('activities.show');
        Route::post('/kegiatan/{schedule}/dokumen', [DocumentController::class, 'create'])
            ->whereNumber('schedule')
            ->middleware('permission:physical-admin.documents.create')
            ->name('documents.create');
        Route::post('/kegiatan/{schedule}/checklist', [ChecklistController::class, 'ensure'])
            ->whereNumber('schedule')
            ->middleware('permission:physical-admin.checklists.manage')
            ->name('checklists.ensure');

        // Daftar dokumen per jenis (setiap submenu memiliki route bernama sendiri).
        foreach (DocumentType::cases() as $type) {
            Route::get('/dokumen/'.$type->menuSlug(), [DocumentController::class, 'index'])
                ->defaults('type', $type->value)
                ->middleware('permission:physical-admin.documents.view')
                ->name('documents.'.$type->menuSlug().'.index');
        }

        Route::get('/dokumen/{document}', [DocumentController::class, 'show'])
            ->whereNumber('document')
            ->middleware('permission:physical-admin.documents.view')
            ->name('documents.show');
        Route::put('/dokumen/{document}', [DocumentController::class, 'update'])
            ->whereNumber('document')
            ->middleware('permission:physical-admin.documents.edit')
            ->name('documents.update');
        Route::post('/dokumen/{document}/segarkan', [DocumentController::class, 'refresh'])
            ->whereNumber('document')
            ->middleware('permission:physical-admin.documents.edit')
            ->name('documents.refresh');
        Route::post('/dokumen/{document}/ajukan', [DocumentController::class, 'submit'])
            ->whereNumber('document')
            ->middleware('permission:physical-admin.documents.edit')
            ->name('documents.submit');
        Route::post('/dokumen/{document}/setujui', [DocumentController::class, 'approve'])
            ->whereNumber('document')
            ->middleware('permission:physical-admin.documents.approve')
            ->name('documents.approve');
        Route::post('/dokumen/{document}/revisi', [DocumentController::class, 'revision'])
            ->whereNumber('document')
            ->middleware('permission:physical-admin.documents.review')
            ->name('documents.revision');
        Route::post('/dokumen/{document}/finalisasi', [DocumentController::class, 'finalize'])
            ->whereNumber('document')
            ->middleware('permission:physical-admin.documents.finalize')
            ->name('documents.finalize');
        Route::post('/dokumen/{document}/batalkan', [DocumentController::class, 'cancel'])
            ->whereNumber('document')
            ->middleware('permission:physical-admin.documents.cancel')
            ->name('documents.cancel');
        Route::post('/dokumen/{document}/koreksi', [DocumentController::class, 'correct'])
            ->whereNumber('document')
            ->middleware('permission:physical-admin.documents.correct')
            ->name('documents.correct');
        Route::post('/dokumen/{document}/arsipkan', [DocumentController::class, 'archive'])
            ->whereNumber('document')
            ->middleware('permission:physical-admin.documents.archive')
            ->name('documents.archive');
        Route::get('/dokumen/{document}/pratinjau', [DocumentController::class, 'preview'])
            ->whereNumber('document')
            ->middleware('permission:physical-admin.documents.print')
            ->name('documents.preview');
        Route::get('/dokumen/{document}/cetak', [DocumentController::class, 'printHtml'])
            ->whereNumber('document')
            ->middleware('permission:physical-admin.documents.print')
            ->name('documents.print');
        Route::get('/dokumen/{document}/pdf', [DocumentController::class, 'pdf'])
            ->whereNumber('document')
            ->middleware('permission:physical-admin.documents.print')
            ->name('documents.pdf');

        // Paket laporan fisik.
        Route::get('/paket-laporan', [PackageController::class, 'index'])
            ->middleware('permission:physical-admin.packages.view')
            ->name('packages.index');
        Route::post('/paket-laporan', [PackageController::class, 'store'])
            ->middleware('permission:physical-admin.packages.manage')
            ->name('packages.store');
        Route::get('/paket-laporan/{package}', [PackageController::class, 'show'])
            ->whereNumber('package')
            ->middleware('permission:physical-admin.packages.view')
            ->name('packages.show');
        Route::put('/paket-laporan/{package}', [PackageController::class, 'update'])
            ->whereNumber('package')
            ->middleware('permission:physical-admin.packages.manage')
            ->name('packages.update');
        Route::post('/paket-laporan/{package}/susun-ulang', [PackageController::class, 'refresh'])
            ->whereNumber('package')
            ->middleware('permission:physical-admin.packages.manage')
            ->name('packages.refresh');
        Route::get('/paket-laporan/{package}/pratinjau', [PackageController::class, 'preview'])
            ->whereNumber('package')
            ->middleware('permission:physical-admin.packages.view')
            ->name('packages.preview');
        Route::post('/paket-laporan/{package}/finalisasi', [PackageController::class, 'finalize'])
            ->whereNumber('package')
            ->middleware('permission:physical-admin.packages.finalize')
            ->name('packages.finalize');
        Route::post('/paket-laporan/{package}/arsipkan', [PackageController::class, 'archive'])
            ->whereNumber('package')
            ->middleware('permission:physical-admin.packages.finalize')
            ->name('packages.archive');
        Route::get('/paket-laporan/{package}/unduh', [PackageController::class, 'download'])
            ->whereNumber('package')
            ->middleware('permission:physical-admin.packages.view')
            ->name('packages.download');

        // Checklist kelengkapan laporan.
        Route::get('/checklist-kelengkapan', [ChecklistController::class, 'index'])
            ->middleware('permission:physical-admin.checklists.view')
            ->name('checklists.index');
        Route::get('/checklist-kelengkapan/{checklist}', [ChecklistController::class, 'show'])
            ->whereNumber('checklist')
            ->middleware('permission:physical-admin.checklists.view')
            ->name('checklists.show');
        Route::put('/checklist-kelengkapan/{checklist}', [ChecklistController::class, 'update'])
            ->whereNumber('checklist')
            ->middleware('permission:physical-admin.checklists.manage')
            ->name('checklists.update');
        Route::post('/checklist-kelengkapan/{checklist}/finalisasi', [ChecklistController::class, 'finalize'])
            ->whereNumber('checklist')
            ->middleware('permission:physical-admin.checklists.manage')
            ->name('checklists.finalize');

        // Template dokumen.
        Route::get('/template-dokumen', [TemplateController::class, 'index'])
            ->middleware('permission:physical-admin.templates.view')
            ->name('templates.index');
        Route::post('/template-dokumen', [TemplateController::class, 'store'])
            ->middleware('permission:physical-admin.templates.manage')
            ->name('templates.store');
        Route::post('/template-dokumen/{template}', [TemplateController::class, 'update'])
            ->whereNumber('template')
            ->middleware('permission:physical-admin.templates.manage')
            ->name('templates.update');
        Route::post('/template-dokumen/{template}/tinjau', [TemplateController::class, 'review'])
            ->whereNumber('template')
            ->middleware('permission:physical-admin.templates.manage')
            ->name('templates.review');
        Route::get('/template-dokumen/{template}/unduh', [TemplateController::class, 'download'])
            ->whereNumber('template')
            ->middleware('permission:physical-admin.templates.view')
            ->name('templates.download');

        // Penomoran dokumen.
        Route::get('/penomoran-dokumen', [NumberingController::class, 'index'])
            ->middleware('permission:physical-admin.numbering.view')
            ->name('numbering.index');
        Route::post('/penomoran-dokumen', [NumberingController::class, 'update'])
            ->middleware('permission:physical-admin.numbering.manage')
            ->name('numbering.update');

        Route::get('/riwayat-pencetakan', [PrintHistoryController::class, 'index'])
            ->middleware('permission:physical-admin.print-history.view')
            ->name('print-history.index');

        Route::get('/arsip-dokumen', [ArchiveController::class, 'index'])
            ->middleware('permission:physical-admin.archive.view')
            ->name('archive.index');

        Route::get('/sertifikat-terbit', [CertificateController::class, 'index'])
            ->middleware('permission:physical-admin.certificates.view')
            ->name('certificates.index');

        // Dokumentasi kegiatan.
        Route::get('/dokumentasi-kegiatan', [DocumentationController::class, 'index'])
            ->middleware('permission:physical-admin.documentation.view')
            ->name('documentation.index');
        Route::post('/dokumentasi-kegiatan', [DocumentationController::class, 'store'])
            ->middleware('permission:physical-admin.documentation.manage')
            ->name('documentation.store');
        Route::get('/dokumentasi-kegiatan/{attachment}/unduh', [DocumentationController::class, 'download'])
            ->whereNumber('attachment')
            ->middleware('permission:physical-admin.documentation.view')
            ->name('documentation.download');
        Route::delete('/dokumentasi-kegiatan/{attachment}', [DocumentationController::class, 'destroy'])
            ->whereNumber('attachment')
            ->middleware('permission:physical-admin.documentation.manage')
            ->name('documentation.destroy');
    });
