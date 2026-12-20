@extends('layouts.guest')

@section('title', 'Verifikasi Sertifikat Digital')

@section('content')
    <main id="main-content" class="py-5">
        <div class="container" style="max-width: 760px;">
            <div class="text-center mb-4">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary text-white shadow-sm mb-2" style="width: 3rem; height: 3rem;">
                    <i class="bi bi-patch-check-fill fs-4"></i>
                </span>
                <h1 class="h4 fw-bold mb-1">Verifikasi Sertifikat Digital</h1>
                <p class="text-muted small mb-0">
                    {{ config('sim_serti.organization', 'LSP Komsindo') }} &middot; SIM-SERTI KOMSINDO
                </p>
            </div>

            @include('certificates.public._result', ['result' => $result])

            <div class="text-center small mt-4">
                <a href="{{ route('verify.index') }}" class="link-secondary text-decoration-none">Verifikasi nomor lain</a>
                &middot;
                <a href="{{ route('home') }}" class="link-secondary text-decoration-none">Kembali ke Beranda</a>
            </div>
        </div>
    </main>
@endsection
