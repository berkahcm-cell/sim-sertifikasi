<?php

namespace App\Modules\AssessmentExecution\routes;

use App\Modules\AssessmentExecution\Http\Controllers\AssessmentEvidenceController;
use App\Modules\AssessmentExecution\Http\Controllers\AssessmentExecutionController;
use App\Modules\AssessmentExecution\Http\Controllers\AssessmentExecutionPrintController;
use App\Modules\AssessmentExecution\Http\Controllers\AssessmentInstrumentController;
use App\Modules\AssessmentExecution\Http\Controllers\AssessmentObservationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Pelaksanaan asesmen dan instrumen (Sprint 17)
|--------------------------------------------------------------------------
|
| Setiap route memakai permission, policy, dan query scoping. Asesor hanya
| dapat mengubah pelaksanaan yang ditugaskan kepadanya. Asesi tidak memiliki
| akses ke endpoint pelaksanaan.
|
*/

Route::middleware(['auth', 'permission:assessment-execution.view'])
    ->prefix('admin/assessment-executions')
    ->name('assessment-executions.')
    ->group(function (): void {
        Route::get('/', [AssessmentExecutionController::class, 'index'])->name('index');
        Route::post('/ensure', [AssessmentExecutionController::class, 'ensure'])
            ->middleware('permission:assessment-execution.update')
            ->name('ensure');
    });

Route::middleware(['auth', 'role:asesor', 'permission:assessment-execution.view-assigned'])
    ->prefix('asesor/pelaksanaan-asesmen')
    ->name('assessment-executions.my.')
    ->group(function (): void {
        Route::get('/', [AssessmentExecutionController::class, 'myIndex'])->name('index');
    });

Route::middleware(['auth', 'permission:assessment-execution.view'])
    ->prefix('assessment-executions')
    ->name('assessment-executions.')
    ->group(function (): void {
        Route::get('/{execution}', [AssessmentExecutionController::class, 'show'])
            ->whereNumber('execution')
            ->name('show');
        Route::get('/{execution}/print', [AssessmentExecutionPrintController::class, 'show'])
            ->whereNumber('execution')
            ->name('print');

        Route::post('/{execution}/start', [AssessmentExecutionController::class, 'start'])
            ->whereNumber('execution')
            ->middleware('permission:assessment-execution.start')
            ->name('start');

        Route::post('/{execution}/plan', [AssessmentExecutionController::class, 'savePlan'])
            ->whereNumber('execution')
            ->middleware('permission:assessment-execution.update')
            ->name('plan.save');

        Route::post('/{execution}/notes', [AssessmentExecutionController::class, 'updateNotes'])
            ->whereNumber('execution')
            ->middleware('permission:assessment-execution.update')
            ->name('notes.update');

        Route::post('/{execution}/instruments/{executionInstrument}/fill', [AssessmentExecutionController::class, 'fillInstrument'])
            ->whereNumber('execution')
            ->whereNumber('executionInstrument')
            ->middleware('permission:assessment-instrument.fill')
            ->name('instruments.fill');

        Route::post('/{execution}/criteria/{criterion}', [AssessmentExecutionController::class, 'updateCriterion'])
            ->whereNumber('execution')
            ->whereNumber('criterion')
            ->middleware('permission:assessment-execution.update')
            ->name('criteria.update');

        Route::post('/{execution}/submit', [AssessmentExecutionController::class, 'submit'])
            ->whereNumber('execution')
            ->middleware('permission:assessment-execution.submit')
            ->name('submit');

        Route::post('/{execution}/accept', [AssessmentExecutionController::class, 'accept'])
            ->whereNumber('execution')
            ->middleware('permission:assessment-execution.review-documentation')
            ->name('accept');

        Route::post('/{execution}/return', [AssessmentExecutionController::class, 'returnDocumentation'])
            ->whereNumber('execution')
            ->middleware('permission:assessment-execution.return-documentation')
            ->name('return');

        Route::post('/{execution}/evidences', [AssessmentEvidenceController::class, 'store'])
            ->whereNumber('execution')
            ->middleware('permission:assessment-evidence.create')
            ->name('evidences.store');

        Route::post('/{execution}/observations', [AssessmentObservationController::class, 'store'])
            ->whereNumber('execution')
            ->middleware('permission:assessment-observation.create')
            ->name('observations.store');

        Route::post('/{execution}/observations/{observation}', [AssessmentObservationController::class, 'update'])
            ->whereNumber('execution')
            ->whereNumber('observation')
            ->middleware('permission:assessment-observation.update')
            ->name('observations.update');

        Route::delete('/{execution}/observations/{observation}', [AssessmentObservationController::class, 'destroy'])
            ->whereNumber('execution')
            ->whereNumber('observation')
            ->middleware('permission:assessment-observation.update')
            ->name('observations.destroy');
    });

Route::middleware(['auth', 'permission:assessment-evidence.view'])
    ->prefix('assessment-evidences')
    ->name('assessment-evidences.')
    ->group(function (): void {
        Route::post('/{evidence}', [AssessmentEvidenceController::class, 'update'])
            ->whereNumber('evidence')
            ->middleware('permission:assessment-evidence.update')
            ->name('update');
        Route::delete('/{evidence}', [AssessmentEvidenceController::class, 'destroy'])
            ->whereNumber('evidence')
            ->middleware('permission:assessment-evidence.update')
            ->name('destroy');
        Route::post('/{evidence}/verify', [AssessmentEvidenceController::class, 'verify'])
            ->whereNumber('evidence')
            ->middleware('permission:assessment-evidence.verify')
            ->name('verify');
        Route::get('/{evidence}/download', [AssessmentEvidenceController::class, 'download'])
            ->whereNumber('evidence')
            ->middleware('permission:assessment-evidence.download')
            ->name('download');
    });

Route::middleware(['auth', 'permission:assessment-instrument.view'])
    ->prefix('assessment-instruments')
    ->name('assessment-instruments.')
    ->group(function (): void {
        Route::get('/', [AssessmentInstrumentController::class, 'index'])->name('index');

        Route::middleware('permission:assessment-instrument.manage')->group(function (): void {
            Route::get('/create', [AssessmentInstrumentController::class, 'create'])->name('create');
            Route::post('/', [AssessmentInstrumentController::class, 'store'])->name('store');
            Route::get('/{instrument}/edit', [AssessmentInstrumentController::class, 'edit'])
                ->whereNumber('instrument')
                ->name('edit');
            Route::put('/{instrument}', [AssessmentInstrumentController::class, 'update'])
                ->whereNumber('instrument')
                ->name('update');
            Route::post('/{instrument}/archive', [AssessmentInstrumentController::class, 'archive'])
                ->whereNumber('instrument')
                ->name('archive');
        });

        Route::get('/{instrument}', [AssessmentInstrumentController::class, 'show'])
            ->whereNumber('instrument')
            ->name('show');
    });
