@extends('layouts.guest')

@section('title', 'Lupa Password')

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
                                    <i class="bi bi-key fs-5"></i>
                                </span>
                                <div>
                                    <h1 class="h5 fw-bold mb-0">Lupa Password</h1>
                                    <p class="small text-muted mb-0">Kami akan mengirim tautan reset ke email Anda.</p>
                                </div>
                            </div>

                            @if (session('status'))
                                <div class="alert alert-info" role="status">{{ session('status') }}</div>
                            @endif

                            <form method="POST" action="{{ route('password.email') }}" novalidate>
                                @csrf

                                <div class="mb-3">
                                    <label for="email" class="form-label fw-semibold">Email terdaftar</label>
                                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email"
                                           name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                                           placeholder="nama@contoh.com">
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                    <i class="bi bi-send me-1"></i> Kirim Tautan Reset
                                </button>
                            </form>

                            <p class="small text-muted mt-4 mb-0">
                                Demi keamanan, kami tidak mengonfirmasi apakah suatu email terdaftar.
                                Periksa juga folder spam jika email tidak segera masuk.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
