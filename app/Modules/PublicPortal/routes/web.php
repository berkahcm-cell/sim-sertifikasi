<?php

use App\Modules\PublicPortal\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Modules\PublicPortal\Http\Controllers\Admin\BannerController as AdminBannerController;
use App\Modules\PublicPortal\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Modules\PublicPortal\Http\Controllers\Admin\FaqController as AdminFaqController;
use App\Modules\PublicPortal\Http\Controllers\Admin\GuideController as AdminGuideController;
use App\Modules\PublicPortal\Http\Controllers\Admin\PublicationController as AdminPublicationController;
use App\Modules\PublicPortal\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Modules\PublicPortal\Http\Controllers\Public\AnnouncementController;
use App\Modules\PublicPortal\Http\Controllers\Public\CertificateVerificationController;
use App\Modules\PublicPortal\Http\Controllers\Public\GuideController;
use App\Modules\PublicPortal\Http\Controllers\Public\HomeController;
use App\Modules\PublicPortal\Http\Controllers\Public\OngoingController;
use App\Modules\PublicPortal\Http\Controllers\Public\ProfileController;
use App\Modules\PublicPortal\Http\Controllers\Public\ScheduleController;
use App\Modules\PublicPortal\Http\Controllers\Public\SchemeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Portal Informasi Publik LSP KOMSINDO (Sprint 21B)
|--------------------------------------------------------------------------
|
| Halaman publik tidak memerlukan login dan hanya menampilkan data yang
| telah disetujui untuk publik. Verifikasi sertifikat memakai throttle
| khusus untuk mencegah enumerasi nomor/token. Area pengelolaan berada
| di bawah /admin/portal-publik dan dilindungi auth, permission, policy,
| serta audit log.
|
*/

Route::get('/', HomeController::class)->name('home');
Route::get('/profil-lsp', ProfileController::class)->name('public.profile');

Route::prefix('skema-sertifikasi')->name('public.schemes.')->group(function (): void {
    Route::get('/', [SchemeController::class, 'index'])->name('index');
    Route::get('/{scheme}', [SchemeController::class, 'show'])->whereNumber('scheme')->name('show');
});

Route::prefix('jadwal-uji')->name('public.schedules.')->group(function (): void {
    Route::get('/', [ScheduleController::class, 'index'])->name('index');
    Route::get('/{schedule}', [ScheduleController::class, 'show'])->whereNumber('schedule')->name('show');
});

Route::get('/uji-berlangsung', OngoingController::class)->name('public.ongoing');

Route::prefix('panduan-asesi')->name('public.guides.')->group(function (): void {
    Route::get('/', [GuideController::class, 'index'])->name('index');
    Route::get('/{slug}/pdf', [GuideController::class, 'pdf'])->where('slug', '[a-z0-9-]+')->name('pdf');
    Route::get('/{slug}', [GuideController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('show');
});

Route::prefix('pengumuman')->name('public.announcements.')->group(function (): void {
    Route::get('/', [AnnouncementController::class, 'index'])->name('index');
    Route::get('/{slug}', [AnnouncementController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('show');
});

Route::middleware('throttle:certificate-verification')
    ->prefix('cek-sertifikat')
    ->name('public.certificates.')
    ->group(function (): void {
        Route::get('/', [CertificateVerificationController::class, 'index'])->name('index');
        Route::get('/{token}', [CertificateVerificationController::class, 'show'])
            ->where('token', '[A-Za-z0-9_-]+')
            ->name('show');
    });

Route::middleware(['auth'])
    ->prefix('admin/portal-publik')
    ->name('admin.public-portal.')
    ->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])
            ->middleware('permission:public_portal.view')
            ->name('dashboard');

        Route::middleware('permission:public_portal.manage-guides')
            ->prefix('panduan')
            ->name('guides.')
            ->group(function (): void {
                Route::get('/', [AdminGuideController::class, 'index'])->name('index');
                Route::get('/create', [AdminGuideController::class, 'create'])->name('create');
                Route::post('/', [AdminGuideController::class, 'store'])->name('store');
                Route::get('/{guide}/edit', [AdminGuideController::class, 'edit'])->whereNumber('guide')->name('edit');
                Route::put('/{guide}', [AdminGuideController::class, 'update'])->whereNumber('guide')->name('update');
                Route::delete('/{guide}', [AdminGuideController::class, 'destroy'])->whereNumber('guide')->name('destroy');
                Route::post('/{guide}/publish', [AdminGuideController::class, 'publish'])->whereNumber('guide')->name('publish');
                Route::post('/{guide}/unpublish', [AdminGuideController::class, 'unpublish'])->whereNumber('guide')->name('unpublish');
            });

        Route::middleware('permission:public_portal.manage-faqs')
            ->prefix('faq')
            ->name('faqs.')
            ->group(function (): void {
                Route::get('/', [AdminFaqController::class, 'index'])->name('index');
                Route::get('/create', [AdminFaqController::class, 'create'])->name('create');
                Route::post('/', [AdminFaqController::class, 'store'])->name('store');
                Route::get('/{faq}/edit', [AdminFaqController::class, 'edit'])->whereNumber('faq')->name('edit');
                Route::put('/{faq}', [AdminFaqController::class, 'update'])->whereNumber('faq')->name('update');
                Route::delete('/{faq}', [AdminFaqController::class, 'destroy'])->whereNumber('faq')->name('destroy');
                Route::post('/{faq}/publish', [AdminFaqController::class, 'publish'])->whereNumber('faq')->name('publish');
                Route::post('/{faq}/unpublish', [AdminFaqController::class, 'unpublish'])->whereNumber('faq')->name('unpublish');
            });

        Route::middleware('permission:public_portal.manage-announcements')
            ->prefix('pengumuman')
            ->name('announcements.')
            ->group(function (): void {
                Route::get('/', [AdminAnnouncementController::class, 'index'])->name('index');
                Route::get('/create', [AdminAnnouncementController::class, 'create'])->name('create');
                Route::post('/', [AdminAnnouncementController::class, 'store'])->name('store');
                Route::get('/{announcement}/edit', [AdminAnnouncementController::class, 'edit'])->whereNumber('announcement')->name('edit');
                Route::put('/{announcement}', [AdminAnnouncementController::class, 'update'])->whereNumber('announcement')->name('update');
                Route::delete('/{announcement}', [AdminAnnouncementController::class, 'destroy'])->whereNumber('announcement')->name('destroy');
                Route::post('/{announcement}/publish', [AdminAnnouncementController::class, 'publish'])->whereNumber('announcement')->name('publish');
                Route::post('/{announcement}/unpublish', [AdminAnnouncementController::class, 'unpublish'])->whereNumber('announcement')->name('unpublish');
            });

        Route::middleware('permission:public_portal.manage-banners')
            ->prefix('banner')
            ->name('banners.')
            ->group(function (): void {
                Route::get('/', [AdminBannerController::class, 'index'])->name('index');
                Route::get('/create', [AdminBannerController::class, 'create'])->name('create');
                Route::post('/', [AdminBannerController::class, 'store'])->name('store');
                Route::get('/{banner}/edit', [AdminBannerController::class, 'edit'])->whereNumber('banner')->name('edit');
                Route::put('/{banner}', [AdminBannerController::class, 'update'])->whereNumber('banner')->name('update');
                Route::delete('/{banner}', [AdminBannerController::class, 'destroy'])->whereNumber('banner')->name('destroy');
                Route::post('/{banner}/publish', [AdminBannerController::class, 'publish'])->whereNumber('banner')->name('publish');
                Route::post('/{banner}/unpublish', [AdminBannerController::class, 'unpublish'])->whereNumber('banner')->name('unpublish');
            });

        Route::middleware('permission:public_portal.manage-publications')
            ->prefix('publikasi')
            ->name('publications.')
            ->group(function (): void {
                Route::get('/', [AdminPublicationController::class, 'index'])->name('index');
                Route::post('/skema/{scheme}/publish', [AdminPublicationController::class, 'publishScheme'])->whereNumber('scheme')->name('schemes.publish');
                Route::post('/skema/{scheme}/unpublish', [AdminPublicationController::class, 'unpublishScheme'])->whereNumber('scheme')->name('schemes.unpublish');
                Route::post('/jadwal/{schedule}', [AdminPublicationController::class, 'updateSchedule'])->whereNumber('schedule')->name('schedules.update');
            });

        Route::middleware('permission:public_portal.manage-settings')
            ->prefix('pengaturan')
            ->name('settings.')
            ->group(function (): void {
                Route::get('/', [AdminSettingsController::class, 'edit'])->name('edit');
                Route::put('/', [AdminSettingsController::class, 'update'])->name('update');
            });
    });
