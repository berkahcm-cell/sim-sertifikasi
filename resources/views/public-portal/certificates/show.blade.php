@extends('layouts.public')

@section('title', 'Verifikasi Sertifikat')

@section('content')
    <section class="portal-hero py-5">
        <div class="container py-2">
            <h1 class="h2 fw-bold mb-2">Verifikasi Sertifikat</h1>
            <p class="mb-0 opacity-75">Hasil verifikasi tautan QR resmi sertifikat.</p>
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    @if ($found && $result)
                        @include('public-portal.certificates._result', ['result' => $result])
                    @else
                        <div class="portal-card p-4 p-lg-5 text-center">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger mb-3" style="width:3.5rem;height:3.5rem;">
                                <i class="bi bi-x-octagon fs-3"></i>
                            </span>
                            <h2 class="h5 fw-bold mb-2">Sertifikat Tidak Ditemukan</h2>
                            <span class="badge text-bg-secondary mb-3">Tidak ditemukan</span>
                            <p class="small text-muted mb-0">
                                Token verifikasi tidak valid atau sertifikat tidak tercatat pada sistem LSP KOMSINDO.
                                Pastikan Anda memindai QR Code resmi dari sertifikat yang diterbitkan LSP.
                            </p>
                        </div>
                    @endif

                    <div class="d-flex flex-wrap justify-content-center gap-3 small mt-4">
                        <a href="{{ route('public.certificates.index') }}" class="text-decoration-none"><i class="bi bi-search me-1"></i>Cek nomor lain</a>
                        <a href="{{ route('home') }}" class="text-decoration-none"><i class="bi bi-house me-1"></i>Kembali ke Beranda</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
