@extends('layouts.guest')

@section('title', 'Beranda')

@section('content')
    <header class="border-bottom bg-white">
        <div class="container py-3">
            <div class="d-flex justify-content-between align-items-center gap-3">
                <a href="{{ route('home') }}" class="d-flex align-items-center gap-2 text-decoration-none text-body">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary text-white shadow-sm" style="width: 2.35rem; height: 2.35rem;">
                        <i class="bi bi-patch-check-fill fs-5"></i>
                    </span>
                    <span>
                        <span class="fw-bold d-block lh-1">SIM-SERTI</span>
                        <span class="small text-muted">KOMSINDO</span>
                    </span>
                </a>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge sim-badge-soft rounded-pill d-none d-sm-inline">Sprint 03</span>
                    <a href="{{ route('health') }}" class="btn btn-sm btn-outline-secondary d-none d-md-inline-flex" target="_blank" rel="noopener">
                        <i class="bi bi-heart-pulse me-1"></i> Status
                    </a>
                    <a href="{{ route('login') }}" class="btn btn-sm btn-primary px-3">
                        <i class="bi bi-speedometer2 me-1"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main id="main-content" class="flex-grow-1">
        <section class="sim-hero">
            <div class="container py-5">
                <div class="row align-items-center g-5 py-lg-4">
                    <div class="col-lg-7">
                        <span class="badge rounded-pill bg-white text-sim-primary mb-3">LSP Komsindo &middot; Versi 1.0</span>
                        <h1 class="display-5 fw-bold lh-sm mb-3">
                            Sistem Informasi Manajemen<br class="d-none d-lg-block"> Sertifikasi Kompetensi
                        </h1>
                        <p class="lead text-white-50 mb-4" style="max-width: 44rem;">
                            Satu platform terintegrasi untuk mengelola mitra, TUK, skema, pendaftaran asesi,
                            penjadwalan, asesmen, keputusan, dan sertifikat digital secara terdokumentasi.
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('login') }}" class="btn btn-light text-sim-primary fw-semibold px-4">
                                <i class="bi bi-arrow-right-circle me-1"></i> Masuk ke Sistem
                            </a>
                            <a href="{{ route('health') }}" class="btn btn-outline-light px-4" target="_blank" rel="noopener">
                                <i class="bi bi-activity me-1"></i> Cek Kesehatan Sistem
                            </a>
                        </div>
                        <div class="d-flex flex-wrap gap-4 mt-4 small text-white-50">
                            <span><i class="bi bi-shield-check me-1"></i> RBAC &amp; tenant scoping</span>
                            <span><i class="bi bi-database-check me-1"></i> PostgreSQL</span>
                            <span><i class="bi bi-phone me-1"></i> Responsif</span>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="sim-hero-card p-4">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <div class="small text-uppercase text-white-50">Keamanan Sprint 03</div>
                                    <div class="h5 fw-bold mb-0">Siap untuk Sprint 04</div>
                                </div>
                                <i class="bi bi-stars fs-3 text-warning"></i>
                            </div>
                            <ul class="list-unstyled mb-0 small">
                                <li class="d-flex align-items-center gap-2 py-2 border-bottom border-light border-opacity-10">
                                    <i class="bi bi-check-circle-fill text-info"></i> Laravel 12 + PHP 8.3
                                </li>
                                <li class="d-flex align-items-center gap-2 py-2 border-bottom border-light border-opacity-10">
                                    <i class="bi bi-check-circle-fill text-info"></i> PostgreSQL + persistent volume
                                </li>
                                <li class="d-flex align-items-center gap-2 py-2 border-bottom border-light border-opacity-10">
                                    <i class="bi bi-check-circle-fill text-info"></i> AdminLTE 4 + Bootstrap 5
                                </li>
                                <li class="d-flex align-items-center gap-2 py-2 border-bottom border-light border-opacity-10">
                                    <i class="bi bi-check-circle-fill text-info"></i> Docker Compose + Nginx
                                </li>
                                <li class="d-flex align-items-center gap-2 py-2">
                                    <i class="bi bi-check-circle-fill text-info"></i> Health endpoint &amp; feature test
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-5 bg-light">
            <div class="container">
                <div class="row g-3">
                    <div class="col-md-6 col-xl-3">
                        <div class="card sim-card h-100">
                            <div class="card-body">
                                <span class="sim-stat-icon bg-primary-subtle text-primary mb-3"><i class="bi bi-diagram-3"></i></span>
                                <h2 class="h6 fw-bold">Modular Monolith</h2>
                                <p class="small text-muted mb-0">Batas modul yang jelas untuk 11 domain bisnis, memudahkan pengembangan bertahap.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="card sim-card h-100">
                            <div class="card-body">
                                <span class="sim-stat-icon bg-success-subtle text-success mb-3"><i class="bi bi-shield-lock"></i></span>
                                <h2 class="h6 fw-bold">Keamanan Berlapis</h2>
                                <p class="small text-muted mb-0">CSRF, security headers, secret berbasis environment, dan konfigurasi Nginx yang aman.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="card sim-card h-100">
                            <div class="card-body">
                                <span class="sim-stat-icon bg-info-subtle text-info mb-3"><i class="bi bi-layers"></i></span>
                                <h2 class="h6 fw-bold">UI Profesional</h2>
                                <p class="small text-muted mb-0">AdminLTE 4 dan Bootstrap 5 dengan tampilan biru-putih yang bersih dan responsif.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="card sim-card h-100">
                            <div class="card-body">
                                <span class="sim-stat-icon bg-warning-subtle text-warning-emphasis mb-3"><i class="bi bi-box-seam"></i></span>
                                <h2 class="h6 fw-bold">Siap Docker</h2>
                                <p class="small text-muted mb-0">PHP-FPM, Nginx, PostgreSQL, dan Node.js terorkestrasi melalui Docker Compose.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-5 bg-white">
            <div class="container">
                <div class="row align-items-center g-4">
                    <div class="col-lg-6">
                        <span class="badge sim-badge-soft rounded-pill mb-2">Roadmap 24 Sprint</span>
                        <h2 class="h3 fw-bold mb-2">Dibangun bertahap, tanpa merusak fondasi</h2>
                        <p class="text-muted mb-0">
                            Sprint 03 berfokus pada autentikasi, profil, dan manajemen pengguna. RBAC penuh disiapkan untuk Sprint 04,
                            dilanjutkan autentikasi, RBAC, pengelolaan mitra dan TUK, hingga sertifikat digital
                            dan pelaporan.
                        </p>
                    </div>
                    <div class="col-lg-6">
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="small text-muted">Sprint 03</div>
                                    <div class="fw-semibold">Foundation</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="small text-muted">Sprint 02</div>
                                    <div class="fw-semibold">Database &amp; Migrasi</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="small text-muted">Sprint 03&ndash;04</div>
                                    <div class="fw-semibold">Autentikasi &amp; RBAC</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="small text-muted">Sprint 05&ndash;24</div>
                                    <div class="fw-semibold">Proses Sertifikasi</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
@endsection
