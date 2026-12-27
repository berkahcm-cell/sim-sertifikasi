@extends('layouts.guest')

@section('title', 'Aktivasi Akun')

@section('content')
    <main id="main-content" class="sim-auth-wrapper">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-5">
                    <div class="card sim-card border-0 shadow-sm">
                        <div class="card-body p-4 p-md-5">
                            <a href="{{ route('login') }}" class="small text-decoration-none d-inline-flex align-items-center gap-1 mb-3">
                                <i class="bi bi-arrow-left"></i> Kembali ke halaman masuk
                            </a>

                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary" style="width: 2.75rem; height: 2.75rem;">
                                    <i class="bi bi-person-check fs-5"></i>
                                </span>
                                <div>
                                    <h1 class="h5 fw-bold mb-0">Aktivasi Akun</h1>
                                    <p class="small text-muted mb-0">Tentukan password untuk mengaktifkan akun Anda.</p>
                                </div>
                            </div>

                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    <ul class="mb-0 ps-4 small">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if (! $invitation)
                                <div class="alert alert-warning small">
                                    Tautan aktivasi tidak valid, sudah kedaluwarsa, atau sudah pernah digunakan.
                                    Silakan hubungi administrator LSP Komsindo bila memerlukan undangan baru.
                                </div>
                                <a href="{{ route('login') }}" class="btn btn-outline-primary w-100">Kembali ke Halaman Masuk</a>
                            @else
                                <div class="alert alert-light border small">
                                    <div><strong>{{ $invitation->user?->name }}</strong></div>
                                    <div class="text-muted">{{ $invitation->email }} · Role: <span class="text-uppercase">{{ $invitation->role }}</span></div>
                                    <div class="text-muted">Berlaku sampai {{ $invitation->expires_at?->format('d-m-Y H:i') }} (Asia/Jakarta).</div>
                                </div>

                                <form method="POST" action="{{ route('account.activation.store', ['token' => $token]) }}" novalidate>
                                    @csrf
                                    <div class="mb-3">
                                        <label for="password" class="form-label fw-semibold">Password Baru <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                                               required autocomplete="new-password" placeholder="Minimal 8 karakter, huruf dan angka">
                                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="mb-4">
                                        <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Password <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                                               required autocomplete="new-password">
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                        <i class="bi bi-check2-circle me-1"></i> Aktifkan Akun
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
