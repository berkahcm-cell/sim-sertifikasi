<?php

use App\Http\Controllers\Dashboard\AdminLspDashboardController;
use App\Http\Controllers\Dashboard\AdminMitraDashboardController;
use App\Http\Controllers\Dashboard\AdminTukDashboardController;
use App\Http\Controllers\Dashboard\AsesiDashboardController;
use App\Http\Controllers\Dashboard\AsesorDashboardController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\DirekturDashboardController;
use App\Http\Controllers\Dashboard\ModuleGroupController;
use App\Http\Controllers\Dashboard\ModuleSearchController;
use App\Http\Controllers\Dashboard\SuperadminDashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
|
| Public landing and health routes stay open. Every dashboard route requires
| an authenticated session, the dashboard.view permission and the matching
| role. /dashboard remains the single entry point and dispatches by role.
|
*/

// Beranda publik didaftarkan oleh modul PublicPortal (route name: home).

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'permission:dashboard.view'])
    ->name('dashboard');

Route::prefix('dashboard')
    ->middleware(['auth', 'permission:dashboard.view'])
    ->group(function (): void {
        Route::get('/modules/search', ModuleSearchController::class)
            ->name('dashboard.modules.search');

        Route::get('/modules/{group}', ModuleGroupController::class)
            ->name('dashboard.modules.show');

        Route::get('/superadmin', SuperadminDashboardController::class)
            ->middleware('role:superadmin')
            ->name('dashboard.superadmin');

        Route::get('/admin-lsp', AdminLspDashboardController::class)
            ->middleware('role:admin_lsp')
            ->name('dashboard.admin-lsp');

        Route::get('/direktur', DirekturDashboardController::class)
            ->middleware('role:direktur')
            ->name('dashboard.direktur');

        Route::get('/admin-mitra', AdminMitraDashboardController::class)
            ->middleware('role:admin_mitra')
            ->name('dashboard.admin-mitra');

        Route::get('/admin-tuk', AdminTukDashboardController::class)
            ->middleware('role:admin_tuk')
            ->name('dashboard.admin-tuk');

        Route::get('/asesor', AsesorDashboardController::class)
            ->middleware('role:asesor')
            ->name('dashboard.asesor');

        Route::get('/asesi', AsesiDashboardController::class)
            ->middleware('role:asesi')
            ->name('dashboard.asesi');
    });
