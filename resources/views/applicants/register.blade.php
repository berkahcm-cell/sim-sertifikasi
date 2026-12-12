@extends('layouts.guest')

@section('title', 'Daftar Akun Asesi')

@section('content')
    <main id="main-content" class="py-4 py-lg-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9 col-xl-8">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary text-white shadow-sm" style="width: 2.75rem; height: 2.75rem;">
                                <i class="bi bi-patch-check-fill fs-4"></i>
                            </span>
                            <span>
                                <span class="fw-bold d-block lh-1">SIM-SERTI</span>
                                <span class="small text-muted">KOMSINDO</span>
                            </span>
                        </a>
                        <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Sudah punya akun
                        </a>
                    </div>

                    <div class="card sim-card">
                        <div class="card-body p-4 p-md-5">
                            <div class="mb-4">
                                <h1 class="h4 fw-bold mb-1">Daftar Akun Asesi</h1>
                                <p class="text-muted small mb-0">
                                    Buat akun untuk memulai pendaftaran sertifikasi. Data pribadi hanya digunakan untuk
                                    keperluan administrasi sertifikasi.
                                </p>
                            </div>

                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i> Periksa kembali data Anda.</div>
                                    <ul class="mb-0 ps-4 small">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('applicant.register.store') }}" novalidate>
                                @csrf

                                <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Akun</h2>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" required maxlength="150">
                                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="username" class="form-label fw-semibold">Username <span class="text-muted small">(opsional)</span></label>
                                        <input type="text" class="form-control @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username') }}" maxlength="50" autocomplete="username">
                                        @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required maxlength="150" autocomplete="email">
                                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="phone" class="form-label fw-semibold">Nomor Telepon/WhatsApp <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone') }}" required maxlength="30">
                                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>

                                <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Identitas</h2>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label for="nik" class="form-label fw-semibold">NIK <span class="text-danger">*</span></label>
                                        <input type="text" inputmode="numeric" class="form-control @error('nik') is-invalid @enderror" id="nik" name="nik" value="{{ old('nik') }}" required maxlength="16" pattern="[0-9]{16}">
                                        @error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-3">
                                        <label for="birth_place" class="form-label fw-semibold">Tempat Lahir <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('birth_place') is-invalid @enderror" id="birth_place" name="birth_place" value="{{ old('birth_place') }}" required maxlength="100">
                                        @error('birth_place')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-3">
                                        <label for="birth_date" class="form-label fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control @error('birth_date') is-invalid @enderror" id="birth_date" name="birth_date" value="{{ old('birth_date') }}" required>
                                        @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-3">
                                        <label for="gender" class="form-label fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                                        <select class="form-select @error('gender') is-invalid @enderror" id="gender" name="gender" required>
                                            <option value="">Pilih</option>
                                            <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                                            <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                                        </select>
                                        @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>

                                <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Keamanan</h2>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required autocomplete="new-password">
                                        <div class="form-text">Minimal 12 karakter, mengandung huruf besar, huruf kecil, dan angka.</div>
                                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="password_confirmation" class="form-label fw-semibold">Ulangi Password <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                                    </div>
                                </div>

                                <div class="form-check mb-4">
                                    <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" value="1" id="terms" name="terms" @checked(old('terms')) required>
                                    <label class="form-check-label small" for="terms">
                                        Saya menyatakan data yang saya berikan benar dan menyetujui pemrosesan data pribadi
                                        untuk keperluan sertifikasi kompetensi.
                                    </label>
                                    @error('terms')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>

                                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                    <i class="bi bi-person-plus me-1"></i> Buat Akun
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="text-center small text-muted mt-4">
                        &copy; {{ date('Y') }} {{ config('sim_serti.organization') }} &middot;
                        <a href="{{ route('home') }}" class="link-secondary">Beranda</a>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
