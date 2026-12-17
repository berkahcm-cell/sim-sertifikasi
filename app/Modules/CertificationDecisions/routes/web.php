<?php

use App\Modules\CertificationDecisions\Http\Controllers\CertificationDecisionController;
use App\Modules\CertificationDecisions\Http\Controllers\CertificationDecisionPrintController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Keputusan sertifikasi (Sprint 19)
|--------------------------------------------------------------------------
|
| Setiap endpoint memakai middleware permission, policy, dan query scoping.
| Keputusan dibuat manual dari hasil asesmen yang lengkap; tidak ada endpoint
| yang menerbitkan sertifikat. Aksi tulis memerlukan permission tersendiri dan
| tetap diverifikasi policy (status, penugasan, independensi, cakupan data).
|
*/

Route::middleware(['auth', 'permission:certification-decision.view'])
    ->prefix('certification-decisions')
    ->name('certification-decisions.')
    ->group(function (): void {
        Route::get('/', [CertificationDecisionController::class, 'index'])->name('index');

        Route::get('/export', [CertificationDecisionController::class, 'export'])
            ->middleware('permission:certification-decision.export')
            ->name('export');

        Route::get('/create', [CertificationDecisionController::class, 'create'])
            ->middleware('permission:certification-decision.create')
            ->name('create');

        Route::post('/', [CertificationDecisionController::class, 'store'])
            ->middleware('permission:certification-decision.create')
            ->name('store');

        Route::get('/{decision}', [CertificationDecisionController::class, 'show'])
            ->whereNumber('decision')
            ->name('show');

        Route::get('/{decision}/print', [CertificationDecisionPrintController::class, 'show'])
            ->whereNumber('decision')
            ->middleware('permission:certification-decision.print')
            ->name('print');

        Route::get('/{decision}/pdf', [CertificationDecisionPrintController::class, 'pdf'])
            ->whereNumber('decision')
            ->middleware('permission:certification-decision.print')
            ->name('pdf');

        Route::post('/{decision}/assign', [CertificationDecisionController::class, 'assign'])
            ->whereNumber('decision')
            ->middleware('permission:certification-decision.assign')
            ->name('assign');

        Route::post('/{decision}/review/start', [CertificationDecisionController::class, 'startReview'])
            ->whereNumber('decision')
            ->middleware('permission:certification-decision.review')
            ->name('review.start');

        Route::post('/{decision}/review/approve', [CertificationDecisionController::class, 'approve'])
            ->whereNumber('decision')
            ->middleware('permission:certification-decision.review')
            ->name('review.approve');

        Route::post('/{decision}/decide', [CertificationDecisionController::class, 'decide'])
            ->whereNumber('decision')
            ->middleware('permission:certification-decision.decide')
            ->name('decide');

        Route::post('/{decision}/return', [CertificationDecisionController::class, 'returnDecision'])
            ->whereNumber('decision')
            ->middleware('permission:certification-decision.return')
            ->name('return');

        Route::post('/{decision}/defer', [CertificationDecisionController::class, 'defer'])
            ->whereNumber('decision')
            ->middleware('permission:certification-decision.defer')
            ->name('defer');

        Route::post('/{decision}/cancel', [CertificationDecisionController::class, 'cancel'])
            ->whereNumber('decision')
            ->middleware('permission:certification-decision.cancel')
            ->name('cancel');

        Route::post('/{decision}/correct', [CertificationDecisionController::class, 'correct'])
            ->whereNumber('decision')
            ->middleware('permission:certification-decision.correct')
            ->name('correct');

        Route::post('/{decision}/attachments', [CertificationDecisionController::class, 'uploadAttachment'])
            ->whereNumber('decision')
            ->middleware('permission:certification-decision.manage-documents')
            ->name('attachments.store');

        Route::delete('/{decision}/attachments/{attachment}', [CertificationDecisionController::class, 'deleteAttachment'])
            ->whereNumber('decision')
            ->whereNumber('attachment')
            ->middleware('permission:certification-decision.manage-documents')
            ->name('attachments.destroy');

        Route::get('/{decision}/attachments/{attachment}/download', [CertificationDecisionController::class, 'downloadAttachment'])
            ->whereNumber('decision')
            ->whereNumber('attachment')
            ->name('attachments.download');
    });
