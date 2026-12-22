<?php

use App\Modules\Reports\Http\Controllers\ReportDashboardController;
use App\Modules\Reports\Http\Controllers\ReportExportController;
use App\Modules\Reports\Http\Controllers\ReportExportHistoryController;
use App\Modules\Reports\Http\Controllers\ReportPageController;
use App\Modules\Reports\Support\ReportCatalog;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Laporan dan Rekapitulasi LSP (Sprint 22)
|--------------------------------------------------------------------------
|
| Semua endpoint berada di balik autentikasi, role internal, permission
| katalog laporan, policy, serta scoping DataScope. Asesi tidak memiliki
| akses ke laporan internal. Ekspor memakai kueri dan filter yang sama
| dengan halaman laporan dan tidak pernah membuka URL publik.
|
*/

Route::middleware(['auth', 'role:superadmin|admin_lsp|direktur|admin_mitra|admin_tuk|asesor'])
    ->prefix('admin/reports')
    ->name('admin.reports.')
    ->group(function (): void {
        Route::get('/', [ReportDashboardController::class, 'index'])
            ->middleware('permission:reports.dashboard.view')
            ->name('dashboard');

        Route::get('/exports', [ReportExportHistoryController::class, 'index'])
            ->middleware('permission:reports.dashboard.view')
            ->name('exports.index');

        foreach (ReportCatalog::all() as $key => $catalog) {
            $permission = 'permission:'.$catalog['permission'];

            Route::get($catalog['slug'], [ReportPageController::class, 'show'])
                ->defaults('report_key', $key)
                ->middleware($permission)
                ->name($key.'.index');

            Route::get($catalog['slug'].'/export', [ReportExportController::class, 'export'])
                ->defaults('report_key', $key)
                ->middleware($permission)
                ->name($key.'.export');
        }
    });
