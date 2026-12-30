@extends('layouts.guest')

@section('title', 'Masuk')

@php
    $loginIdentity = app(\App\Modules\ApplicationSettings\Services\ApplicationSettingsService::class)->identity();
    $loginLogo = $loginIdentity['logo_url'] ?? null;
@endphp

@section('content')
    <main id="main-content" class="sim-auth-wrapper">
        <div class="container py-4 py-lg-5">
            <div class="row justify-content-center align-items-stretch g-0 sim-auth-shell">
                <div class="col-lg-5 d-none d-lg-flex">
                    <div class="sim-auth-aside p-5 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-white text-decoration-none mb-4">
                                @if ($loginLogo)
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-white shadow-sm p-1" style="width: 3.25rem; height: 3.25rem;">
                                        <img src="{{ $loginLogo }}" alt="Logo {{ $loginIdentity['lsp_name'] }}" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                    </span>
                                @else
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-white text-primary shadow-sm" style="width: 2.75rem; height: 2.75rem;">
                                        <i class="bi bi-patch-check-fill fs-4"></i>
                                    </span>
                                @endif
                                <span>
                                    <span class="fw-bold d-block lh-1 fs-5">{{ $loginIdentity['app_name'] }}</span>
                                    <span class="small text-white-50">{{ $loginIdentity['lsp_name'] }}</span>
                                </span>
                            </a>
                            <h2 class="h3 fw-bold mb-3">Sistem Informasi Manajemen Sertifikasi Kompetensi</h2>
                            <p class="text-white-50 mb-0">
                                Platform terpadu {{ $loginIdentity['lsp_name'] }} untuk mengelola mitra, TUK, skema,
                                asesi, asesmen, dan sertifikasi secara aman dan terdokumentasi.
                            </p>
                        </div>
                        <ul class="list-unstyled small text-white-50 mb-0">
                            <li class="d-flex align-items-center gap-2 py-1"><i class="bi bi-shield-lock"></i> Sesi aman dan terlindungi</li>
                            <li class="d-flex align-items-center gap-2 py-1"><i class="bi bi-people"></i> Hak akses berbasis role</li>
                            <li class="d-flex align-items-center gap-2 py-1"><i class="bi bi-clock-history"></i> Riwayat aktivitas masuk</li>
                        </ul>
                    </div>
                </div>

                <div class="col-lg-7 bg-white">
                    <div class="p-4 p-md-5 h-100 d-flex flex-column justify-content-center">
                        <div class="d-lg-none text-center mb-4">
                            @if ($loginLogo)
                                <img src="{{ $loginLogo }}" alt="Logo {{ $loginIdentity['lsp_name'] }}" class="mb-2" style="height: 3.25rem; width: 3.25rem; object-fit: contain;">
                            @else
                                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary text-white shadow-sm mb-2" style="width: 3rem; height: 3rem;">
                                    <i class="bi bi-patch-check-fill fs-3"></i>
                                </span>
                            @endif
                            <div class="fw-bold">{{ $loginIdentity['app_name'] }}</div>
                            <div class="small text-muted">{{ $loginIdentity['lsp_name'] }} &middot; {{ $loginIdentity['app_footer_text'] }}</div>
                        </div>

                        <div class="mb-4">
                            <h1 class="h4 fw-bold mb-1">Masuk ke akun Anda</h1>
                            <p class="text-muted small mb-0">Gunakan email atau username yang terdaftar.</p>
                        </div>

                        @if (session('status'))
                            <div class="alert alert-info d-flex gap-2" role="status">
                                <i class="bi bi-info-circle-fill mt-1"></i>
                                <div>{{ session('status') }}</div>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger d-flex gap-2" role="alert">
                                <i class="bi bi-exclamation-octagon-fill mt-1"></i>
                                <div>
                                    @foreach ($errors->all() as $error)
                                        <div>{{ $error }}</div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.store') }}" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label for="login" class="form-label fw-semibold">Email atau Username</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-body-tertiary"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control @error('login') is-invalid @enderror" id="login" name="login"
                                           value="{{ old('login') }}" required autofocus autocomplete="username"
                                           placeholder="nama@contoh.com atau username">
                                </div>
                                @error('login')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <label for="password" class="form-label fw-semibold">Password</label>
                                    <a href="{{ route('password.request') }}" class="small text-decoration-none">Lupa password?</a>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text bg-body-tertiary"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                                           required autocomplete="current-password" placeholder="Masukkan password">
                                    <button class="btn btn-outline-secondary" type="button" data-password-toggle="password"
                                            aria-label="Tampilkan atau sembunyikan password">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                @error('password')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" value="1" id="remember" name="remember" @checked(old('remember'))>
                                <label class="form-check-label" for="remember">Ingat saya di perangkat ini</label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                            </button>
                        </form>

                        <div class="sim-login-note p-3 mt-4 small text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            Belum memiliki akun?
                            <a href="{{ route('register.asesi.form') }}" class="fw-semibold text-decoration-none">Daftar akun Asesi</a>
                            atau
                            <a href="{{ route('register.asesor.form') }}" class="fw-semibold text-decoration-none">daftar akun Asesor</a>.
                            Untuk role lain, hubungi administrator {{ $loginIdentity['lsp_name'] }}.
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center small text-muted mt-4">
                &copy; {{ date('Y') }} {{ $loginIdentity['lsp_name'] }} &middot;
                <a href="{{ route('home') }}" class="link-secondary">Beranda</a> &middot;
                <a href="{{ route('health') }}" class="link-secondary" target="_blank" rel="noopener">Status Sistem</a>
            </div>
        </div>
    </main>

    @push('scripts')
        <script>
            document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
                button.addEventListener('click', function () {
                    const input = document.getElementById(button.dataset.passwordToggle);
                    const icon = button.querySelector('i');
                    if (!input) return;
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    icon.classList.toggle('bi-eye', !show);
                    icon.classList.toggle('bi-eye-slash', show);
                });
            });
        </script>
    @endpush
@endsection
