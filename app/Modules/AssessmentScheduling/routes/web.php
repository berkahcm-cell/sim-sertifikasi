<?php

use App\Modules\AssessmentScheduling\Http\Controllers\AsesiScheduleController;
use App\Modules\AssessmentScheduling\Http\Controllers\AssessmentScheduleController;
use App\Modules\AssessmentScheduling\Http\Controllers\ScheduleParticipantController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Assessment scheduling routes (Sprint 15)
|--------------------------------------------------------------------------
|
| Route admin memakai permission assessment-schedule.* dan Policy. Setiap
| query dimulai dari DataScope sehingga Admin Mitra/TUK dan Asesi hanya
| melihat jadwal sesuai kewenangannya.
|
*/

Route::middleware(['auth', 'permission:assessment-schedule.view'])
    ->prefix('admin/assessment-schedules')
    ->name('assessment-schedules.')
    ->group(function (): void {
        Route::get('/', [AssessmentScheduleController::class, 'index'])->name('index');
        Route::get('/export', [AssessmentScheduleController::class, 'export'])
            ->middleware('permission:assessment-schedule.export')
            ->name('export');
        Route::get('/calendar', [AssessmentScheduleController::class, 'calendar'])
            ->middleware('permission:assessment-schedule.view-calendar')
            ->name('calendar');
        Route::get('/calendar/events', [AssessmentScheduleController::class, 'calendarEvents'])
            ->middleware('permission:assessment-schedule.view-calendar')
            ->name('calendar.events');
        Route::get('/create', [AssessmentScheduleController::class, 'create'])
            ->middleware('permission:assessment-schedule.create')
            ->name('create');
        Route::post('/', [AssessmentScheduleController::class, 'store'])
            ->middleware('permission:assessment-schedule.create')
            ->name('store');
        Route::get('/{schedule}', [AssessmentScheduleController::class, 'show'])
            ->whereNumber('schedule')
            ->name('show');
        Route::get('/{schedule}/edit', [AssessmentScheduleController::class, 'edit'])
            ->whereNumber('schedule')
            ->middleware('permission:assessment-schedule.update')
            ->name('edit');
        Route::put('/{schedule}', [AssessmentScheduleController::class, 'update'])
            ->whereNumber('schedule')
            ->middleware('permission:assessment-schedule.update')
            ->name('update');
        Route::delete('/{schedule}', [AssessmentScheduleController::class, 'destroyDraft'])
            ->whereNumber('schedule')
            ->middleware('permission:assessment-schedule.delete-draft')
            ->name('destroy');

        Route::post('/{schedule}/publish', [AssessmentScheduleController::class, 'publish'])
            ->whereNumber('schedule')
            ->middleware('permission:assessment-schedule.publish')
            ->name('publish');
        Route::post('/{schedule}/confirm', [AssessmentScheduleController::class, 'confirm'])
            ->whereNumber('schedule')
            ->middleware('permission:assessment-schedule.confirm')
            ->name('confirm');
        Route::post('/{schedule}/start', [AssessmentScheduleController::class, 'start'])
            ->whereNumber('schedule')
            ->middleware('permission:assessment-schedule.confirm')
            ->name('start');
        Route::post('/{schedule}/complete', [AssessmentScheduleController::class, 'complete'])
            ->whereNumber('schedule')
            ->middleware('permission:assessment-schedule.confirm')
            ->name('complete');
        Route::post('/{schedule}/cancel', [AssessmentScheduleController::class, 'cancel'])
            ->whereNumber('schedule')
            ->middleware('permission:assessment-schedule.cancel')
            ->name('cancel');
        Route::post('/{schedule}/reschedule', [AssessmentScheduleController::class, 'reschedule'])
            ->whereNumber('schedule')
            ->middleware('permission:assessment-schedule.reschedule')
            ->name('reschedule');
        Route::post('/{schedule}/publikasi', [AssessmentScheduleController::class, 'updatePublication'])
            ->whereNumber('schedule')
            ->middleware('permission:public_portal.manage-publications')
            ->name('publication.update');

        Route::get('/{schedule}/participants', [ScheduleParticipantController::class, 'index'])
            ->whereNumber('schedule')
            ->middleware('permission:assessment-schedule.manage-participants')
            ->name('participants.index');
        Route::post('/{schedule}/participants', [ScheduleParticipantController::class, 'store'])
            ->whereNumber('schedule')
            ->middleware('permission:assessment-schedule.manage-participants')
            ->name('participants.store');
        Route::post('/{schedule}/participants/bulk', [ScheduleParticipantController::class, 'bulk'])
            ->whereNumber('schedule')
            ->middleware('permission:assessment-schedule.manage-participants')
            ->name('participants.bulk');
        Route::post('/{schedule}/participants/{participant}/confirm', [ScheduleParticipantController::class, 'confirm'])
            ->whereNumber('schedule')
            ->whereNumber('participant')
            ->middleware('permission:assessment-schedule.manage-participants')
            ->name('participants.confirm');
        Route::post('/{schedule}/participants/{participant}/cancel', [ScheduleParticipantController::class, 'cancel'])
            ->whereNumber('schedule')
            ->whereNumber('participant')
            ->middleware('permission:assessment-schedule.manage-participants')
            ->name('participants.cancel');
        Route::post('/{schedule}/participants/{participant}/transfer', [ScheduleParticipantController::class, 'transfer'])
            ->whereNumber('schedule')
            ->whereNumber('participant')
            ->middleware('permission:assessment-schedule.manage-participants')
            ->name('participants.transfer');
    });

Route::middleware(['auth', 'role:asesi', 'permission:assessment-schedule.view-own'])
    ->prefix('asesi/jadwal-asesmen')
    ->name('assessment-schedules.my.')
    ->group(function (): void {
        Route::get('/', [AsesiScheduleController::class, 'index'])->name('index');
        Route::get('/{schedule}', [AsesiScheduleController::class, 'show'])
            ->whereNumber('schedule')
            ->name('show');
    });
