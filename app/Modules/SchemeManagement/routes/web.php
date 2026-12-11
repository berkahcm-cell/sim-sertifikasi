<?php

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
