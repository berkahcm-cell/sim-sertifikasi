@extends('layouts.guest')

@section('title', 'Sertifikat Tidak Ditemukan')

@section('content')
    <main id="main-content" class="py-5">
        <div class="container" style="max-width: 760px;">
            <div class="text-center mb-4">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-danger text-white shadow-sm mb-2" style="width: 3rem; height: 3rem;">
                    <i class="bi bi-x-octagon-fill fs-4"></i>
                </span>
                <h1 class="h4 fw-bold mb-1">Sertifikat Tidak Ditemukan</h1>
                <p class="text-muted small mb-0">SIM-SERTI KOMSINDO &middot; Verifikasi Publik</p>
            </div>

            <div class="alert alert-danger">
                <i class="bi bi-shield-x me-1"></i>
                Tautan verifikasi tidak valid atau sertifikat tidak terdaftar. Jangan gunakan dokumen sebagai bukti kompetensi
                sebelum keasliannya dikonfirmasi kepada LSP penerbit.
            </div>

            <div class="text-center small mt-4">
                <a href="{{ route('verify.index') }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-search me-1"></i> Verifikasi dengan Nomor Sertifikat
                </a>
                <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm ms-1">Beranda</a>
            </div>
        </div>
    </main>
@endsection
