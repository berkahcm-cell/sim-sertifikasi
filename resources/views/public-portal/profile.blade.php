@extends('layouts.public')

@section('title', 'Profil LSP')

@section('content')
    <section class="portal-hero py-5">
        <div class="container py-3">
            <div class="d-flex flex-wrap align-items-center gap-3">
                @if (! empty($identity['logo_url']))
                    <span class="d-inline-flex align-items-center justify-content-center bg-white rounded-4 shadow-sm p-2" style="width:4rem;height:4rem;">
                        <img src="{{ $identity['logo_url'] }}" alt="Logo {{ $identity['lsp_name'] ?? 'LSP' }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                    </span>
                @endif
                <div>
                    <span class="badge rounded-pill bg-white bg-opacity-25 text-white mb-2">Profil Lembaga</span>
                    <h1 class="h2 fw-bold mb-2">{{ $identity['lsp_name'] ?? 'LSP Komsindo' }}</h1>
                    <p class="mb-0 opacity-75">{{ $identity['app_footer_text'] ?? 'Sistem Informasi Manajemen Sertifikasi Kompetensi' }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="portal-card p-4 h-100">
                        <h2 class="h5 fw-bold mb-3"><i class="bi bi-building me-1 text-primary"></i> Identitas Lembaga</h2>
                        <dl class="row small mb-0 g-2">
                            <dt class="col-sm-4 text-muted fw-normal">Nama LSP</dt>
                            <dd class="col-sm-8 fw-semibold mb-2">{{ $identity['lsp_name'] ?? '-' }}</dd>
                            <dt class="col-sm-4 text-muted fw-normal">Kode Lembaga</dt>
                            <dd class="col-sm-8 fw-semibold mb-2 font-monospace">{{ $identity['lsp_code'] ?? '-' }}</dd>
                            <dt class="col-sm-4 text-muted fw-normal">Alamat</dt>
                            <dd class="col-sm-8 mb-2">{{ $identity['lsp_address'] ?? '-' }}</dd>
                            <dt class="col-sm-4 text-muted fw-normal">Kontak</dt>
                            <dd class="col-sm-8 mb-2">{{ $identity['lsp_contact'] ?? '-' }}</dd>
                            <dt class="col-sm-4 text-muted fw-normal">Email</dt>
                            <dd class="col-sm-8 mb-2">{{ $identity['lsp_email'] ?: '-' }}</dd>
                            <dt class="col-sm-4 text-muted fw-normal">Situs Web</dt>
                            <dd class="col-sm-8 mb-0">{{ $identity['lsp_website'] ?: '-' }}</dd>
                        </dl>
                        <hr>
                        <p class="small text-muted mb-0">
                            Data identitas di atas bersumber dari pengaturan aplikasi LSP. Perubahan dilakukan oleh pengelola sistem
                            melalui menu pengaturan aplikasi, bukan melalui portal publik.
                        </p>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="portal-card p-4 mb-4">
                        <h2 class="h5 fw-bold mb-3"><i class="bi bi-bar-chart-line me-1 text-primary"></i> Data Publik Saat Ini</h2>
                        <div class="row g-3 text-center">
                            <div class="col-6">
                                <div class="fs-4 fw-bold text-primary">{{ $stats['active_schemes'] }}</div>
                                <div class="small text-muted">Skema Terpublikasi</div>
                            </div>
                            <div class="col-6">
                                <div class="fs-4 fw-bold text-primary">{{ $stats['public_schedules'] }}</div>
                                <div class="small text-muted">Jadwal Uji Publik</div>
                            </div>
                            <div class="col-6">
                                <div class="fs-4 fw-bold text-primary">{{ $stats['guides'] }}</div>
                                <div class="small text-muted">Panduan Asesi</div>
                            </div>
                            <div class="col-6">
                                <div class="fs-4 fw-bold text-primary">{{ $stats['faqs'] }}</div>
                                <div class="small text-muted">FAQ</div>
                            </div>
                        </div>
                    </div>
                    <div class="portal-card p-4">
                        <h2 class="h5 fw-bold mb-3"><i class="bi bi-link-45deg me-1 text-primary"></i> Tautan Cepat</h2>
                        <div class="d-grid gap-2">
                            <a href="{{ route('public.schemes.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-journal-check me-2"></i>Skema Sertifikasi</a>
                            <a href="{{ route('public.schedules.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-calendar3 me-2"></i>Jadwal Uji Kompetensi</a>
                            <a href="{{ route('public.certificates.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-shield-check me-2"></i>Cek Sertifikat</a>
                            <a href="{{ route('public.guides.index') }}" class="btn btn-outline-primary text-start"><i class="bi bi-book me-2"></i>Panduan Asesi</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
