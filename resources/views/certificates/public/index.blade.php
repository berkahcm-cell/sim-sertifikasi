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

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <form method="GET" action="{{ route('verify.index') }}" class="row g-2 align-items-end">
                        <div class="col-12 col-md-8">
                            <label class="form-label small fw-semibold" for="number">Nomor Sertifikat</label>
                            <input id="number" type="text" name="number" class="form-control" maxlength="120"
                                   value="{{ $number }}" placeholder="mis. KOMSINDO/SKEMA/2026/000001" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-shield-check me-1"></i> Verifikasi
                            </button>
                        </div>
                    </form>
                    <p class="small text-muted mb-0 mt-3">
                        Anda juga dapat memindai QR Code yang tercantum pada sertifikat untuk membuka tautan verifikasi resmi.
                        Halaman ini hanya menampilkan ringkasan status dan tidak menampilkan NIK, alamat, kontak, atau data internal.
                    </p>
                </div>
            </div>

            @if ($searched && $result)
                @include('certificates.public._result', ['result' => $result])
            @elseif ($searched)
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Sertifikat dengan nomor tersebut tidak ditemukan. Pastikan nomor sertifikat sudah benar.
                </div>
            @endif

            <div class="text-center small mt-4">
                <a href="{{ route('home') }}" class="link-secondary text-decoration-none">&larr; Kembali ke Beranda</a>
            </div>
        </div>
    </main>
@endsection
