@extends('layouts.guest')

@section('title', 'Reset Password')

@section('content')
    <main id="main-content" class="sim-auth-wrapper">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-5">
                    <div class="card sim-card border-0 shadow-sm">
                        <div class="card-body p-4 p-md-5">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary" style="width: 2.75rem; height: 2.75rem;">
                                    <i class="bi bi-shield-lock fs-5"></i>
                                </span>
                                <div>
                                    <h1 class="h5 fw-bold mb-0">Reset Password</h1>
                                    <p class="small text-muted mb-0">Buat password baru untuk akun Anda.</p>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('password.store') }}" novalidate>
                                @csrf
                                <input type="hidden" name="token" value="{{ $token }}">

                                <div class="mb-3">
                                    <label for="email" class="form-label fw-semibold">Email</label>
                                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email"
                                           name="email" value="{{ old('email', $email) }}" required autocomplete="email">
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label fw-semibold">Password baru</label>
                                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password"
                                           name="password" required autocomplete="new-password">
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">Minimal 8 karakter, kombinasikan huruf dan angka.</div>
                                </div>

                                <div class="mb-4">
                                    <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi password baru</label>
                                    <input type="password" class="form-control" id="password_confirmation"
                                           name="password_confirmation" required autocomplete="new-password">
                                </div>

                                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                    <i class="bi bi-check2-circle me-1"></i> Simpan Password Baru
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
