<?php

use App\Modules\TUKManagement\Http\Controllers\TukController;
use App\Modules\TUKManagement\Http\Controllers\TukDocumentController;
use App\Modules\TUKManagement\Http\Controllers\TukFacilityController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TUK management routes
|--------------------------------------------------------------------------
|
| Semua route memakai permission middleware. Controller tetap memanggil
| Gate/Policy sehingga ID TUK dari URL tidak dapat memperluas akses.
|
*/

Route::middleware(['auth', 'permission:tuks.create'])->group(function (): void {
    Route::get('/tuks/create', [TukController::class, 'create'])->name('tuks.create');
    Route::post('/tuks', [TukController::class, 'store'])->name('tuks.store');
});

Route::middleware(['auth', 'permission:tuks.view'])->group(function (): void {
    Route::get('/tuks', [TukController::class, 'index'])->name('tuks.index');
    Route::get('/tuks/{tuk}', [TukController::class, 'show'])->name('tuks.show');
    Route::get('/tuks/{tuk}/activity', [TukController::class, 'activity'])->name('tuks.activity');

    Route::get('/tuks/{tuk}/facilities', [TukFacilityController::class, 'index'])
        ->name('tuks.facilities.index');

    Route::get('/tuks/{tuk}/documents', [TukDocumentController::class, 'index'])
        ->name('tuks.documents.index');
    Route::get('/tuks/{tuk}/documents/{document}/download', [TukDocumentController::class, 'download'])
        ->whereNumber('document')
        ->name('tuks.documents.download');
});

Route::middleware(['auth', 'permission:tuks.update'])->group(function (): void {
    Route::get('/tuks/{tuk}/edit', [TukController::class, 'edit'])->name('tuks.edit');
    Route::put('/tuks/{tuk}', [TukController::class, 'update'])->name('tuks.update');
});

Route::middleware(['auth', 'permission:tuks.verify'])->group(function (): void {
    Route::patch('/tuks/{tuk}/status', [TukController::class, 'updateStatus'])->name('tuks.status');
});

Route::middleware(['auth', 'permission:tuks.manage_facilities'])->group(function (): void {
    Route::post('/tuks/{tuk}/facilities', [TukFacilityController::class, 'store'])
        ->name('tuks.facilities.store');
    Route::put('/tuks/{tuk}/facilities/{facility}', [TukFacilityController::class, 'update'])
        ->whereNumber('facility')
        ->name('tuks.facilities.update');
    Route::delete('/tuks/{tuk}/facilities/{facility}', [TukFacilityController::class, 'destroy'])
        ->whereNumber('facility')
        ->name('tuks.facilities.destroy');
});

Route::middleware(['auth', 'permission:tuks.manage_documents'])->group(function (): void {
    Route::post('/tuks/{tuk}/documents', [TukDocumentController::class, 'store'])
        ->name('tuks.documents.store');
    Route::patch('/tuks/{tuk}/documents/{document}/verify', [TukDocumentController::class, 'verify'])
        ->whereNumber('document')
        ->name('tuks.documents.verify');
    Route::delete('/tuks/{tuk}/documents/{document}', [TukDocumentController::class, 'destroy'])
        ->whereNumber('document')
        ->name('tuks.documents.destroy');
});
