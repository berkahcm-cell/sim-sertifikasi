<?php

use App\Modules\PartnerManagement\Http\Controllers\MitraAdminUserController;
use App\Modules\PartnerManagement\Http\Controllers\MitraController;
use App\Modules\PartnerManagement\Http\Controllers\MitraDocumentController;
use App\Modules\PartnerManagement\Http\Controllers\MitraTukController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Partner management routes
|--------------------------------------------------------------------------
|
| Setiap route memakai permission middleware dan tetap memeriksa Policy di
| controller. ID mitra dari URL tidak pernah menjadi dasar otorisasi tanpa
| pemeriksaan DataScope.
|
*/

Route::middleware(['auth', 'permission:mitras.create'])->group(function (): void {
    Route::get('/mitras/create', [MitraController::class, 'create'])->name('mitras.create');
    Route::post('/mitras', [MitraController::class, 'store'])->name('mitras.store');
});

Route::middleware(['auth', 'permission:mitras.update'])->group(function (): void {
    Route::get('/mitras/{mitra}/edit', [MitraController::class, 'edit'])->name('mitras.edit');
    Route::put('/mitras/{mitra}', [MitraController::class, 'update'])->name('mitras.update');
});

Route::middleware(['auth', 'permission:mitras.view'])->group(function (): void {
    Route::get('/mitras', [MitraController::class, 'index'])->name('mitras.index');
    Route::get('/mitras/{mitra}', [MitraController::class, 'show'])->name('mitras.show');
    Route::get('/mitras/{mitra}/activity', [MitraController::class, 'activity'])->name('mitras.activity');

    Route::patch('/mitras/{mitra}/status', [MitraController::class, 'updateStatus'])->name('mitras.status');

    Route::get('/mitras/{mitra}/documents', [MitraDocumentController::class, 'index'])
        ->name('mitras.documents.index');
    Route::get('/mitras/{mitra}/documents/{document}/download', [MitraDocumentController::class, 'download'])
        ->whereNumber('document')
        ->name('mitras.documents.download');
});

Route::middleware(['auth', 'permission:mitras.manage_documents'])->group(function (): void {
    Route::post('/mitras/{mitra}/documents', [MitraDocumentController::class, 'store'])
        ->name('mitras.documents.store');
    Route::patch('/mitras/{mitra}/documents/{document}/verify', [MitraDocumentController::class, 'verify'])
        ->whereNumber('document')
        ->name('mitras.documents.verify');
    Route::delete('/mitras/{mitra}/documents/{document}', [MitraDocumentController::class, 'destroy'])
        ->whereNumber('document')
        ->name('mitras.documents.destroy');
});

Route::middleware(['auth', 'permission:mitras.manage_admin_users'])->group(function (): void {
    Route::get('/mitras/{mitra}/admin-users', [MitraAdminUserController::class, 'index'])
        ->name('mitras.admin-users.index');
    Route::post('/mitras/{mitra}/admin-users', [MitraAdminUserController::class, 'store'])
        ->name('mitras.admin-users.store');
    Route::post('/mitras/{mitra}/admin-users/{user}/reset-password', [MitraAdminUserController::class, 'sendReset'])
        ->whereNumber('user')
        ->name('mitras.admin-users.reset-password');
    Route::patch('/mitras/{mitra}/admin-users/{user}/status', [MitraAdminUserController::class, 'updateStatus'])
        ->whereNumber('user')
        ->name('mitras.admin-users.status');
});

Route::middleware(['auth', 'permission:tuks.create'])->group(function (): void {
    Route::post('/mitras/{mitra}/tuk', [MitraTukController::class, 'store'])->name('mitras.tuk.store');
});
