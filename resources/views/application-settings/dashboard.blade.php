@extends('layouts.app')

@section('title', 'Pengaturan Aplikasi')

@section('page-header')
    <x-page-header title="Pengaturan Aplikasi" subtitle="Pusat konfigurasi identitas LSP, layout, penomoran dokumen, template administrasi asesmen, sertifikat, notifikasi/email verifikasi akun, dan pembayaran.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Pengaturan Aplikasi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <span class="badge text-bg-light border"><i class="bi bi-person-gear me-1"></i>Superadmin</span>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('application-settings._nav')
    @include('components.flash')

    <div class="row g-3 mb-3">
        @foreach ($sections as $section)
            <div class="col-md-6 col-xl-4">
                <div class="card sim-card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary" style="width: 2.25rem; height: 2.25rem;">
                                <i class="bi {{ $section['icon'] }}"></i>
                            </span>
                            <div class="fw-semibold">{{ $section['label'] }}</div>
                        </div>
                        <p class="small text-muted flex-grow-1 mb-3">{{ $section['summary'] }}</p>
                        <a href="{{ route($section['route']) }}" class="btn btn-outline-primary btn-sm align-self-start">
                            Buka <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Pengaturan Terakhir Diperbarui</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Grup</th><th>Kunci</th><th>Diperbarui</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($updatedSettings as $setting)
                                <tr>
                                    <td class="small"><span class="badge text-bg-light border">{{ $setting->group }}</span></td>
                                    <td class="small font-monospace text-break">{{ $setting->key }}</td>
                                    <td class="small text-muted">{{ $setting->updated_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">Belum ada pengaturan yang diubah dari default.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i> Cakupan Integrasi</div>
                <div class="card-body small">
                    <ul class="mb-0 ps-3">
                        <li>Identitas aplikasi/LSP dipakai pada judul, sidebar, navbar, footer, halaman tamu, laporan, sertifikat, dan kop dokumen.</li>
                        <li>Penomoran memengaruhi nomor registrasi, invoice, pembayaran, sertifikat, dan dokumen administrasi asesmen berikutnya.</li>
                        <li>Template administrasi asesmen terhubung ke pengelolaan template dan cetak dokumen internal.</li>
                        <li>Notifikasi &amp; email mengatur kanal email, transport SMTP, pengirim, subjek, footer, serta subjek dan masa berlaku email verifikasi pendaftaran akun.</li>
                        <li>Pembayaran memakai layanan pengaturan pembayaran yang sama dengan modul keuangan.</li>
                        <li>Backup &amp; Restore dikelola pada modul tersendiri di menu Pengaturan Aplikasi.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
