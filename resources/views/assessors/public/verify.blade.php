@extends('layouts.guest')

@section('title', 'Verifikasi Email Pendaftaran Asesor')

@section('content')
    <main id="main-content" class="sim-auth-wrapper">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6">
                    <div class="card sim-card border-0 shadow-sm">
                        <div class="card-body p-4 p-md-5 text-center">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary mb-3" style="width: 3rem; height: 3rem;">
                                <i class="bi bi-envelope-check fs-4"></i>
                            </span>
                            <h1 class="h5 fw-bold">Verifikasi Email Pendaftaran Asesor</h1>

                            @if ($errors->any())
                                <div class="alert alert-danger text-start" role="alert">
                                    <ul class="mb-0 ps-4 small">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <p class="text-muted small">
                                Halo <strong>{{ $registration->name }}</strong>, konfirmasi bahwa alamat email
                                <strong>{{ $registration->maskedEmail() }}</strong> benar milik Anda.
                            </p>

                            @if ($registration->isVerified())
                                <div class="alert alert-success small text-start">
                                    Email ini sudah diverifikasi. Akun Asesor Anda sudah aktif. Silakan masuk.
                                </div>
                                <a href="{{ route('login') }}" class="btn btn-primary">Masuk</a>
                            @elseif ($registration->isExpired() || ! $registration->isPending())
                                <div class="alert alert-warning small text-start">
                                    Tautan verifikasi sudah tidak berlaku. Silakan lakukan pendaftaran ulang.
                                </div>
                                <a href="{{ route('register.asesor.form') }}" class="btn btn-outline-primary">Daftar Ulang</a>
                            @else
                                <p class="small text-muted">
                                    Tautan berlaku sampai {{ $registration->expires_at?->format('d-m-Y H:i') }} (Asia/Jakarta).
                                </p>
                                <form method="POST" action="{{ $verifyUrl }}">
                                    @csrf
                                    <button type="submit" class="btn btn-primary py-2 fw-semibold">
                                        <i class="bi bi-check2-circle me-1"></i> Verifikasi dan Aktifkan Akun
                                    </button>
                                </form>
                            @endif

                            <div class="mt-4">
                                <a href="{{ route('register.asesor.status', ['registration' => $registration->uuid]) }}" class="small text-decoration-none">
                                    Lihat status pendaftaran
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
