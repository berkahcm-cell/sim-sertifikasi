<?php

use App\Modules\AssessmentResults\Http\Controllers\AssessmentResultController;
use App\Modules\AssessmentResults\Http\Controllers\AssessmentResultPrintController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Hasil asesmen K/BK dan rekomendasi asesor (Sprint 18)
|--------------------------------------------------------------------------
|
| Setiap endpoint memakai permission, policy, dan query scoping. Asesor hanya
| dapat mengubah laporan yang ditugaskan kepadanya. Reviewer administratif
| tidak dapat mengubah nilai K/BK. Asesi hanya dapat melihat laporan miliknya.
|
*/

Route::middleware(['auth', 'permission:assessment-result.view'])
    ->prefix('admin/assessment-results')
    ->name('assessment-results.')
    ->group(function (): void {
        Route::get('/', [AssessmentResultController::class, 'index'])->name('index');
    });

Route::middleware(['auth', 'role:asesor', 'permission:assessment-result.view-assigned'])
    ->prefix('asesor/hasil-asesmen')
    ->name('assessment-results.my.')
    ->group(function (): void {
        Route::get('/', [AssessmentResultController::class, 'myIndex'])->name('index');
    });

Route::middleware(['auth', 'permission:assessment-result.view'])
    ->prefix('assessment-results')
    ->name('assessment-results.')
    ->group(function (): void {
        Route::get('/open/{execution}', [AssessmentResultController::class, 'open'])
            ->whereNumber('execution')
            ->middleware('permission:assessment-result.update')
            ->name('open');

        Route::get('/{result}', [AssessmentResultController::class, 'show'])
            ->whereNumber('result')
            ->name('show');

        Route::get('/{result}/print', [AssessmentResultPrintController::class, 'show'])
            ->whereNumber('result')
            ->name('print');

        Route::get('/{result}/pdf', [AssessmentResultPrintController::class, 'pdf'])
            ->whereNumber('result')
            ->name('pdf');

        Route::post('/{result}/details', [AssessmentResultController::class, 'saveDetails'])
            ->whereNumber('result')
            ->middleware('permission:assessment-result.update')
            ->name('details.save');

        Route::post('/{result}/evidences', [AssessmentResultController::class, 'linkEvidence'])
            ->whereNumber('result')
            ->middleware('permission:assessment-result.link-evidence')
            ->name('evidences.link');

        Route::delete('/{result}/details/{detail}/evidences/{evidence}', [AssessmentResultController::class, 'unlinkEvidence'])
            ->whereNumber('result')
            ->whereNumber('detail')
            ->whereNumber('evidence')
            ->middleware('permission:assessment-result.link-evidence')
            ->name('evidences.unlink');

        Route::post('/{result}/submit', [AssessmentResultController::class, 'submit'])
            ->whereNumber('result')
            ->middleware('permission:assessment-result.submit')
            ->name('submit');

        Route::post('/{result}/review', [AssessmentResultController::class, 'accept'])
            ->whereNumber('result')
            ->middleware('permission:assessment-result-review.review')
            ->name('review.accept');

        Route::post('/{result}/return', [AssessmentResultController::class, 'returnResult'])
            ->whereNumber('result')
            ->middleware('permission:assessment-result-review.return')
            ->name('review.return');

        Route::post('/{result}/close', [AssessmentResultController::class, 'close'])
            ->whereNumber('result')
            ->middleware('permission:assessment-result-review.close')
            ->name('review.close');
    });
