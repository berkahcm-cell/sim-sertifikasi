<?php

namespace App\Modules\AssessorAssignment\routes;

use App\Modules\AssessorAssignment\Http\Controllers\AssessorAssignmentController;
use App\Modules\AssessorAssignment\Http\Controllers\MyAssignmentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Penugasan asesor (Sprint 16)
|--------------------------------------------------------------------------
|
| Admin LSP mengelola penawaran, konfirmasi, penggantian, dan pembatalan.
| Asesor hanya dapat melihat dan merespons penugasannya sendiri.
|
*/

Route::middleware(['auth', 'permission:assessor-assignment.view'])
    ->prefix('admin/assessor-assignments')
    ->name('assessor-assignments.')
    ->group(function (): void {
        Route::get('/', [AssessorAssignmentController::class, 'index'])->name('index');
        Route::get('/schedules', [AssessorAssignmentController::class, 'schedules'])->name('schedules');
        Route::get('/availability', [AssessorAssignmentController::class, 'availability'])
            ->middleware('permission:assessor-assignment.manage-availability')
            ->name('availability');
        Route::post('/availability', [AssessorAssignmentController::class, 'storeAvailability'])
            ->middleware('permission:assessor-assignment.manage-availability')
            ->name('availability.store');
        Route::delete('/availability/{availability}', [AssessorAssignmentController::class, 'destroyAvailability'])
            ->whereNumber('availability')
            ->middleware('permission:assessor-assignment.manage-availability')
            ->name('availability.destroy');

        Route::get('/schedules/{schedule}', [AssessorAssignmentController::class, 'show'])
            ->whereNumber('schedule')
            ->name('show');
        Route::get('/schedules/{schedule}/create', [AssessorAssignmentController::class, 'create'])
            ->whereNumber('schedule')
            ->middleware('permission:assessor-assignment.create')
            ->name('create');
        Route::post('/schedules/{schedule}', [AssessorAssignmentController::class, 'store'])
            ->whereNumber('schedule')
            ->middleware('permission:assessor-assignment.create')
            ->name('store');
        Route::post('/schedules/{schedule}/requirements', [AssessorAssignmentController::class, 'updateRequirement'])
            ->whereNumber('schedule')
            ->middleware('permission:assessor-assignment.manage-requirements')
            ->name('requirements.update');

        Route::post('/{assignment}/confirm', [AssessorAssignmentController::class, 'confirm'])
            ->whereNumber('assignment')
            ->middleware('permission:assessor-assignment.confirm')
            ->name('confirm');
        Route::post('/{assignment}/replace', [AssessorAssignmentController::class, 'replace'])
            ->whereNumber('assignment')
            ->middleware('permission:assessor-assignment.replace')
            ->name('replace');
        Route::post('/{assignment}/cancel', [AssessorAssignmentController::class, 'cancel'])
            ->whereNumber('assignment')
            ->middleware('permission:assessor-assignment.cancel')
            ->name('cancel');
    });

Route::middleware(['auth', 'role:asesor', 'permission:assessor-assignment.view-own'])
    ->prefix('asesor/penugasan-saya')
    ->name('assessor-assignments.my.')
    ->group(function (): void {
        Route::get('/', [MyAssignmentController::class, 'index'])->name('index');
        Route::get('/{assignment}', [MyAssignmentController::class, 'show'])
            ->whereNumber('assignment')
            ->name('show');
        Route::post('/{assignment}/accept', [MyAssignmentController::class, 'accept'])
            ->whereNumber('assignment')
            ->middleware('permission:assessor-assignment.respond-own')
            ->name('accept');
        Route::post('/{assignment}/reject', [MyAssignmentController::class, 'reject'])
            ->whereNumber('assignment')
            ->middleware('permission:assessor-assignment.respond-own')
            ->name('reject');
    });
