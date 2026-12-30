@extends('layouts.guest')

@section('title', 'Status Pendaftaran Akun Asesor')

@section('content')
    <main id="main-content" class="sim-auth-wrapper">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-9 col-lg-7">
                    <div class="card sim-card border-0 shadow-sm">
                        <div class="card-body p-4 p-md-5">
                            <a href="{{ route('login') }}" class="small text-decoration-none d-inline-flex align-items-center gap-1 mb-3">
                                <i class="bi bi-arrow-left"></i> Kembali ke halaman masuk
                            </a>

                            <h1 class="h5 fw-bold mb-1">Status Pendaftaran Akun Asesor</h1>
                            <p class="small text-muted">Pantau status verifikasi email pendaftaran akun Anda.</p>

                            @if (session('status'))
                                <div class="alert alert-info small" role="status">{{ session('status') }}</div>
                            @endif
                            @if (session('success'))
                                <div class="alert alert-success small" role="status">{{ session('success') }}</div>
                            @endif
                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    <ul class="mb-0 ps-4 small">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if ($registration)
                                @php
                                    $badge = match ($registration->status) {
                                        'verified' => 'success',
                                        'expired' => 'warning',
                                        'rejected' => 'danger',
                                        default => 'secondary',
                                    };
                                    $label = match ($registration->status) {
                                        'verified' => 'Terverifikasi - Akun Aktif',
                                        'expired' => 'Kedaluwarsa',
                                        'rejected' => 'Ditolak',
                                        'pending_verification' => 'Menunggu Verifikasi Email',
                                        default => $registration->status,
                                    };
                                @endphp
                                <div class="border rounded-3 p-3 mb-3">
                                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                                        <div>
                                            <div class="fw-semibold">{{ $registration->name }}</div>
                                            <div class="small text-muted">{{ $registration->maskedEmail() }}</div>
                                        </div>
                                        <span class="badge text-bg-{{ $badge }} align-self-start">{{ $label }}</span>
                                    </div>
                                    <dl class="row small mb-0">
                                        <dt class="col-sm-4">Nomor Registrasi</dt>
                                        <dd class="col-sm-8 font-monospace">{{ $registration->uuid }}</dd>
                                        <dt class="col-sm-4">Tanggal Daftar</dt>
                                        <dd class="col-sm-8">{{ $registration->created_at?->format('d-m-Y H:i') }} (Asia/Jakarta)</dd>
                                        @if ($registration->expires_at && $registration->isPending())
                                            <dt class="col-sm-4">Batas Verifikasi</dt>
                                            <dd class="col-sm-8">{{ $registration->expires_at->format('d-m-Y H:i') }} (Asia/Jakarta)</dd>
                                        @endif
                                        @if ($registration->verified_at)
                                            <dt class="col-sm-4">Terverifikasi Pada</dt>
                                            <dd class="col-sm-8">{{ $registration->verified_at->format('d-m-Y H:i') }} (Asia/Jakarta)</dd>
                                        @endif
                                        @if ($registration->isRejected() && $registration->rejection_reason)
                                            <dt class="col-sm-4">Alasan Penolakan</dt>
                                            <dd class="col-sm-8">{{ $registration->rejection_reason }}</dd>
                                        @endif
                                    </dl>
                                </div>

                                @if ($registration->isVerified())
                                    <div class="alert alert-success small">
                                        Akun Asesor Anda sudah aktif. Silakan masuk menggunakan email dan password yang telah Anda daftarkan.
                                    </div>
                                    <a href="{{ route('login') }}" class="btn btn-primary">
                                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                                    </a>
                                @elseif ($registration->isRejected())
                                    <div class="alert alert-danger small">
                                        Pendaftaran akun ini ditolak. Silakan hubungi administrator LSP bila memerlukan klarifikasi.
                                    </div>
                                    <a href="{{ route('register.asesor.form') }}" class="btn btn-outline-primary">Daftar Ulang</a>
                                @elseif ($registration->isPending() && ! $registration->isExpired())
                                    <div class="alert alert-info small">
                                        Periksa kotak masuk email Anda dan klik tautan verifikasi yang telah dikirim.
                                        Email belum masuk? Periksa folder spam atau daftar ulang setelah tautan kedaluwarsa.
                                    </div>
                                @else
                                    <div class="alert alert-warning small">
                                        Pendaftaran ini sudah tidak dapat diverifikasi. Silakan daftar ulang.
                                    </div>
                                    <a href="{{ route('register.asesor.form') }}" class="btn btn-outline-primary">Daftar Ulang</a>
                                @endif
                            @else
                                <form method="GET" action="{{ route('register.asesor.status') }}" class="mb-3">
                                    <label for="email" class="form-label fw-semibold">Cari dengan email</label>
                                    <div class="input-group">
                                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                                               value="{{ $lookupEmail }}" placeholder="nama@contoh.com" required>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-search me-1"></i> Cek Status
                                        </button>
                                    </div>
                                    @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </form>
                                <p class="small text-muted mb-3">
                                    Masukkan email yang Anda gunakan saat mendaftar untuk melihat status verifikasi terbaru.
                                </p>
                            @endif

                            <div class="mt-4 small">
                                Belum punya akun?
                                <a href="{{ route('register.asesor.form') }}" class="text-decoration-none">Daftar sebagai Asesor</a>
                                &middot;
                                <a href="{{ route('register.asesi.form') }}" class="text-decoration-none">Daftar sebagai Asesi</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
