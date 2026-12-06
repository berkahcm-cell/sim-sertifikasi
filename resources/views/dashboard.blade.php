@extends('layouts.app')

@section('title', 'Dashboard')

@section('page-header')
    <x-page-header
        title="Dashboard"
        subtitle="Ringkasan fondasi aplikasi dan kesiapan Sprint 01."
    >
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-12">
            <div class="card sim-card border-0 overflow-hidden">
                <div class="card-body p-4 p-lg-5" style="background: linear-gradient(120deg, #eff6ff 0%, #ffffff 62%);">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-8">
                            <span class="badge sim-badge-soft rounded-pill mb-2">Sprint 01 &middot; Foundation</span>
                            <h2 class="h4 fw-bold mb-2">Selamat datang di SIM-SERTI KOMSINDO</h2>
                            <p class="text-muted mb-3">
                                Fondasi Laravel 12, PostgreSQL, AdminLTE 4, dan Docker telah disiapkan untuk mendukung
                                seluruh siklus sertifikasi kompetensi LSP Komsindo.
                            </p>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('health') }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm px-3">
                                    <i class="bi bi-heart-pulse me-1"></i> Periksa Health Endpoint
                                </a>
                                <a href="#modul" class="btn btn-outline-primary btn-sm px-3">
                                    <i class="bi bi-diagram-3 me-1"></i> Lihat Modul
                                </a>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="sim-login-note p-3">
                                <div class="small text-uppercase fw-semibold text-muted mb-1">Tanggal sistem</div>
                                <div class="fw-semibold">{{ now()->translatedFormat('l, j F Y') }}</div>
                                <div class="small text-muted mt-2">
                                    <i class="bi bi-clock me-1"></i>Zona waktu Asia/Jakarta
                                </div>
                                <div class="small text-muted">
                                    <i class="bi bi-shield-lock me-1"></i>Autentikasi tersedia pada Sprint 03
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
            <div class="card sim-stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="sim-stat-label">Mitra</span>
                        <span class="sim-stat-icon bg-primary-subtle text-primary"><i class="bi bi-building"></i></span>
                    </div>
                    <div class="sim-stat-value">&mdash;</div>
                    <div class="small text-muted mt-1">Modul tersedia Sprint 06</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card sim-stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="sim-stat-label">TUK</span>
                        <span class="sim-stat-icon bg-info-subtle text-info"><i class="bi bi-geo-alt"></i></span>
                    </div>
                    <div class="sim-stat-value">&mdash;</div>
                    <div class="small text-muted mt-1">Modul tersedia Sprint 07</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card sim-stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="sim-stat-label">Skema</span>
                        <span class="sim-stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-journal-check"></i></span>
                    </div>
                    <div class="sim-stat-value">&mdash;</div>
                    <div class="small text-muted mt-1">Modul tersedia Sprint 09</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card sim-stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="sim-stat-label">Sertifikat</span>
                        <span class="sim-stat-icon bg-success-subtle text-success"><i class="bi bi-award"></i></span>
                    </div>
                    <div class="sim-stat-value">&mdash;</div>
                    <div class="small text-muted mt-1">Modul tersedia Sprint 20</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="card sim-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-activity me-2"></i>Status Fondasi Aplikasi</span>
                    <span class="badge sim-badge-soft rounded-pill">Sprint 01</span>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class="bi bi-braces me-2 text-primary"></i>Laravel 12 &amp; PHP 8.3 runtime</span>
                            <span class="badge text-bg-success">Aktif</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class="bi bi-database-check me-2 text-primary"></i>Koneksi PostgreSQL</span>
                            <span class="badge text-bg-success">Terhubung</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class="bi bi-layout-text-window-reverse me-2 text-primary"></i>AdminLTE 4, Bootstrap 5, Vite</span>
                            <span class="badge text-bg-success">Terpasang</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class="bi bi-diagram-3 me-2 text-primary"></i>Struktur modular monolith</span>
                            <span class="badge text-bg-success">11 modul</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class="bi bi-heart-pulse me-2 text-primary"></i>Health endpoint</span>
                            <span class="badge text-bg-success">Tersedia</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <span><i class="bi bi-box-seam me-2 text-primary"></i>Konfigurasi Docker Compose</span>
                            <span class="badge text-bg-info">Siap diuji</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-header"><i class="bi bi-signpost-split me-2"></i>Langkah Berikutnya</div>
                <div class="card-body">
                    <div class="d-flex gap-3">
                        <span class="sim-stat-icon bg-primary text-white flex-shrink-0"><i class="bi bi-2-circle"></i></span>
                        <div>
                            <div class="fw-semibold">Sprint 02 &mdash; Database &amp; Migrasi</div>
                            <p class="small text-muted mb-2">
                                Penyusunan ERD awal, migration, foreign key, index, dan seeder dasar untuk entitas
                                mitra, TUK, skema, asesi, dan sertifikasi.
                            </p>
                            <span class="badge text-bg-light border">Belum dimulai</span>
                        </div>
                    </div>
                    <hr>
                    <div class="small text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        Sprint berikutnya tidak boleh merusak fondasi Sprint 01.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3" id="modul">
        <div class="col-lg-7">
            <div class="card sim-card h-100">
                <div class="card-header"><i class="bi bi-grid-1x2 me-2"></i>Modul dalam Roadmap</div>
                <div class="card-body">
                    <div class="row g-2">
                        @foreach ($modules as $module)
                            <div class="col-md-6">
                                <div class="sim-module-item d-flex align-items-center gap-2">
                                    <span class="text-primary"><i class="bi {{ $module['icon'] }}"></i></span>
                                    <span class="small fw-semibold flex-grow-1">{{ $module['name'] }}</span>
                                    <span class="badge text-bg-light border text-muted fw-normal">S{{ Str::before($module['sprint'], ' ') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="small text-muted mt-3">
                        <i class="bi bi-lock me-1"></i>
                        Modul ditampilkan sebagai placeholder. Fitur bisnis akan diimplementasikan sesuai sprint masing-masing.
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-header"><i class="bi bi-signpost-2 me-2"></i>Alur Sertifikasi</div>
                <div class="card-body">
                    <ol class="list-group list-group-numbered list-group-flush">
                        <li class="list-group-item px-0 py-2">Pendaftaran dan pemilihan skema</li>
                        <li class="list-group-item px-0 py-2">APL-01 dan verifikasi dokumen</li>
                        <li class="list-group-item px-0 py-2">APL-02 dan asesmen mandiri</li>
                        <li class="list-group-item px-0 py-2">Penjadwalan dan penugasan asesor</li>
                        <li class="list-group-item px-0 py-2">Pelaksanaan asesmen dan rekomendasi</li>
                        <li class="list-group-item px-0 py-2">Keputusan dan penerbitan sertifikat</li>
                    </ol>
                    <a href="{{ route('health') }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary w-100 mt-3">
                        <i class="bi bi-code-slash me-1"></i> Lihat respons JSON health
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
