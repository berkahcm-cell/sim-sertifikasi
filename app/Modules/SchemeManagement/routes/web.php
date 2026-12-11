<?php

use App\Modules\SchemeManagement\Http\Controllers\CompetencyElementController;
use App\Modules\SchemeManagement\Http\Controllers\CompetencyExportController;
use App\Modules\SchemeManagement\Http\Controllers\CompetencyImportController;
use App\Modules\SchemeManagement\Http\Controllers\CompetencyUnitController;
use App\Modules\SchemeManagement\Http\Controllers\PerformanceCriterionController;
use App\Modules\SchemeManagement\Http\Controllers\SchemeController;
use App\Modules\SchemeManagement\Http\Controllers\SchemeDocumentController;
use App\Modules\SchemeManagement\Http\Controllers\SchemeVersionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Scheme management routes
|--------------------------------------------------------------------------
|
| Semua route memakai permission middleware. Controller tetap memanggil
| Gate/Policy dan DataScope sehingga ID skema dari URL tidak dapat
| memperluas akses lintas peran.
|
*/

Route::middleware(['auth', 'permission:schemes.create'])->group(function (): void {
    Route::get('/schemes/create', [SchemeController::class, 'create'])->name('schemes.create');
    Route::post('/schemes', [SchemeController::class, 'store'])->name('schemes.store');
});

Route::middleware(['auth', 'permission:schemes.view'])->group(function (): void {
    Route::get('/schemes', [SchemeController::class, 'index'])->name('schemes.index');
    Route::get('/schemes/{scheme}', [SchemeController::class, 'show'])->name('schemes.show');
    Route::get('/schemes/{scheme}/activity', [SchemeController::class, 'activity'])->name('schemes.activity');

    Route::get('/schemes/{scheme}/documents', [SchemeDocumentController::class, 'index'])
        ->name('schemes.documents.index');
    Route::get('/schemes/{scheme}/documents/{document}/download', [SchemeDocumentController::class, 'download'])
        ->whereNumber('document')
        ->name('schemes.documents.download');
});

Route::middleware(['auth', 'permission:schemes.update'])->group(function (): void {
    Route::get('/schemes/{scheme}/edit', [SchemeController::class, 'edit'])->name('schemes.edit');
    Route::put('/schemes/{scheme}', [SchemeController::class, 'update'])->name('schemes.update');
});

Route::middleware(['auth', 'permission:schemes.change_status'])->group(function (): void {
    Route::patch('/schemes/{scheme}/status', [SchemeController::class, 'updateStatus'])->name('schemes.status');
});

Route::middleware(['auth', 'permission:schemes.delete'])->group(function (): void {
    Route::delete('/schemes/{scheme}', [SchemeController::class, 'destroy'])->name('schemes.destroy');
});

Route::middleware(['auth', 'permission:schemes.manage_versions'])->group(function (): void {
    Route::post('/schemes/{scheme}/versions', [SchemeVersionController::class, 'store'])
        ->name('schemes.versions.store');
});

Route::middleware(['auth', 'permission:schemes.manage_documents'])->group(function (): void {
    Route::post('/schemes/{scheme}/documents', [SchemeDocumentController::class, 'store'])
        ->name('schemes.documents.store');
    Route::delete('/schemes/{scheme}/documents/{document}', [SchemeDocumentController::class, 'destroy'])
        ->whereNumber('document')
        ->name('schemes.documents.destroy');
});

/*
|--------------------------------------------------------------------------
| Competency unit management routes (Sprint 10)
|--------------------------------------------------------------------------
|
| Unit kompetensi selalu terikat skema. Route statis (import/export/template)
| dideklarasikan sebelum route model binding dan parameter dibatasi angka agar
| tidak tertukar. Controller tetap memverifikasi kepemilikan elemen/KUK.
|
*/

Route::middleware(['auth', 'permission:competency_units.view'])->group(function (): void {
    Route::get('/competency-units', [CompetencyUnitController::class, 'index'])->name('competency-units.index');
    Route::get('/competency-units/{unit}', [CompetencyUnitController::class, 'show'])
        ->whereNumber('unit')
        ->name('competency-units.show');
});

Route::middleware(['auth', 'permission:competency_units.create'])->group(function (): void {
    Route::get('/competency-units/create', [CompetencyUnitController::class, 'create'])->name('competency-units.create');
    Route::post('/competency-units', [CompetencyUnitController::class, 'store'])->name('competency-units.store');
});

Route::middleware(['auth', 'permission:competency_units.update'])->group(function (): void {
    Route::get('/competency-units/{unit}/edit', [CompetencyUnitController::class, 'edit'])
        ->whereNumber('unit')
        ->name('competency-units.edit');
    Route::put('/competency-units/{unit}', [CompetencyUnitController::class, 'update'])
        ->whereNumber('unit')
        ->name('competency-units.update');
    Route::patch('/competency-units/{unit}/status', [CompetencyUnitController::class, 'updateStatus'])
        ->whereNumber('unit')
        ->name('competency-units.status');
});

Route::middleware(['auth', 'permission:competency_units.delete'])->group(function (): void {
    Route::delete('/competency-units/{unit}', [CompetencyUnitController::class, 'destroy'])
        ->whereNumber('unit')
        ->name('competency-units.destroy');
});

Route::middleware(['auth', 'permission:competency_elements.manage'])->group(function (): void {
    Route::post('/competency-units/{unit}/elements', [CompetencyElementController::class, 'store'])
        ->whereNumber('unit')
        ->name('competency-units.elements.store');
    Route::put('/competency-units/{unit}/elements/{element}', [CompetencyElementController::class, 'update'])
        ->whereNumber('unit')
        ->whereNumber('element')
        ->name('competency-units.elements.update');
    Route::delete('/competency-units/{unit}/elements/{element}', [CompetencyElementController::class, 'destroy'])
        ->whereNumber('unit')
        ->whereNumber('element')
        ->name('competency-units.elements.destroy');
});

Route::middleware(['auth', 'permission:performance_criteria.manage'])->group(function (): void {
    Route::post('/competency-units/{unit}/elements/{element}/criteria', [PerformanceCriterionController::class, 'store'])
        ->whereNumber('unit')
        ->whereNumber('element')
        ->name('competency-units.elements.criteria.store');
    Route::put('/competency-units/{unit}/elements/{element}/criteria/{criterion}', [PerformanceCriterionController::class, 'update'])
        ->whereNumber('unit')
        ->whereNumber('element')
        ->whereNumber('criterion')
        ->name('competency-units.elements.criteria.update');
    Route::delete('/competency-units/{unit}/elements/{element}/criteria/{criterion}', [PerformanceCriterionController::class, 'destroy'])
        ->whereNumber('unit')
        ->whereNumber('element')
        ->whereNumber('criterion')
        ->name('competency-units.elements.criteria.destroy');
});

Route::middleware(['auth', 'permission:competency_units.import'])->group(function (): void {
    Route::get('/competency-units/import', [CompetencyImportController::class, 'index'])->name('competency-units.import');
    Route::get('/competency-units/import/template', [CompetencyImportController::class, 'template'])
        ->name('competency-units.import.template');
    Route::post('/competency-units/import/preview', [CompetencyImportController::class, 'preview'])
        ->name('competency-units.import.preview');
    Route::post('/competency-units/import/confirm', [CompetencyImportController::class, 'confirm'])
        ->name('competency-units.import.confirm');
    Route::post('/competency-units/import/cancel', [CompetencyImportController::class, 'cancel'])
        ->name('competency-units.import.cancel');
    Route::get('/competency-units/import/history', [CompetencyImportController::class, 'history'])
        ->name('competency-units.import.history');
});

Route::middleware(['auth', 'permission:competency_units.export'])->group(function (): void {
    Route::get('/competency-units/export/units', [CompetencyExportController::class, 'units'])
        ->name('competency-units.export.units');
    Route::get('/competency-units/export/hierarchy', [CompetencyExportController::class, 'hierarchy'])
        ->name('competency-units.export.hierarchy');
});
