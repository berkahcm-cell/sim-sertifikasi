@extends('layouts.guest')

@section('title', 'Pendaftaran Akun Asesor')

@section('content')
    <main id="main-content" class="sim-auth-wrapper">
        <div class="container py-4 py-lg-5">
            <div class="row justify-content-center">
                <div class="col-lg-9 col-xl-8">
                    <div class="card sim-card border-0 shadow-sm">
                        <div class="card-body p-4 p-md-5">
                            <a href="{{ route('login') }}" class="small text-decoration-none d-inline-flex align-items-center gap-1 mb-3">
                                <i class="bi bi-arrow-left"></i> Kembali ke halaman masuk
                            </a>

                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary" style="width: 2.75rem; height: 2.75rem;">
                                    <i class="bi bi-person-badge fs-5"></i>
                                </span>
                                <div>
                                    <h1 class="h5 fw-bold mb-0">Pendaftaran Akun Asesor</h1>
                                    <p class="small text-muted mb-0">Buat akun Asesor untuk mengakses layanan SIM-SERTI KOMSINDO.</p>
                                </div>
                            </div>

                            <div class="alert alert-info small">
                                <i class="bi bi-info-circle me-1"></i>
                                Pendaftaran akun ini <strong>bukan</strong> penetapan asesor atau penugasan asesmen.
                                Setelah email diverifikasi, akun dan profil asesor dibuat. Penetapan kewenangan skema dan
                                penugasan tetap mengikuti proses LSP.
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

                            <form method="POST" action="{{ route('register.asesor.store') }}" novalidate>
                                @csrf
                                {{-- Honeypot anti-bot: wajib kosong. --}}
                                <div class="d-none" aria-hidden="true">
                                    <label for="website">Website</label>
                                    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off" value="">
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                                               value="{{ old('name') }}" required maxlength="255" autocomplete="name">
                                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="title" class="form-label fw-semibold">Gelar</label>
                                        <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title"
                                               value="{{ old('title') }}" maxlength="100" placeholder="Contoh: S.Kom., M.T.">
                                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="national_id" class="form-label fw-semibold">NIK <span class="text-danger">*</span></label>
                                        <input type="text" inputmode="numeric" class="form-control @error('national_id') is-invalid @enderror" id="national_id" name="national_id"
                                               value="{{ old('national_id') }}" required maxlength="32" placeholder="8-32 digit NIK">
                                        @error('national_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="phone" class="form-label fw-semibold">Nomor HP <span class="text-danger">*</span></label>
                                        <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone"
                                               value="{{ old('phone') }}" required maxlength="30" placeholder="08xxxxxxxxxx" autocomplete="tel">
                                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                                               value="{{ old('email') }}" required maxlength="150" autocomplete="email">
                                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="competency_field" class="form-label fw-semibold">Bidang Kompetensi</label>
                                        <input type="text" class="form-control @error('competency_field') is-invalid @enderror" id="competency_field" name="competency_field"
                                               value="{{ old('competency_field') }}" maxlength="200" placeholder="Contoh: Teknologi Informasi">
                                        @error('competency_field')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="certificate_number" class="form-label fw-semibold">Nomor Sertifikat Asesor</label>
                                        <input type="text" class="form-control @error('certificate_number') is-invalid @enderror" id="certificate_number" name="certificate_number"
                                               value="{{ old('certificate_number') }}" maxlength="100" placeholder="Bila sudah memiliki">
                                        @error('certificate_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="address" class="form-label fw-semibold">Alamat <span class="text-danger">*</span></label>
                                        <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address"
                                                  rows="2" required maxlength="1000">{{ old('address') }}</textarea>
                                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                                               required autocomplete="new-password" placeholder="Minimal 8 karakter, huruf dan angka">
                                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Password <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                                               required autocomplete="new-password">
                                    </div>
                                </div>

                                <div class="form-check mt-4">
                                    <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" value="1" id="terms" name="terms" required @checked(old('terms'))>
                                    <label class="form-check-label small" for="terms">
                                        Saya menyetujui syarat penggunaan dan kebijakan privasi pengelolaan data pribadi
                                        SIM-SERTI KOMSINDO. <span class="text-danger">*</span>
                                    </label>
                                    @error('terms')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <p class="small text-muted mt-3 mb-4">
                                    Setelah mendaftar, kami mengirim tautan verifikasi ke email Anda. Akun dan profil asesor
                                    baru dibuat setelah email berhasil diverifikasi.
                                </p>

                                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                    <i class="bi bi-envelope-check me-1"></i> Daftar dan Kirim Verifikasi Email
                                </button>
                            </form>

                            <div class="d-flex flex-wrap justify-content-between gap-2 mt-4 small">
                                <a href="{{ route('register.asesor.status') }}" class="text-decoration-none">Cek status pendaftaran</a>
                                <a href="{{ route('login') }}" class="text-decoration-none">Sudah punya akun? Masuk</a>
                            </div>
                            <div class="mt-2 small text-muted">
                                Ingin mendaftar sebagai Asesi?
                                <a href="{{ route('register.asesi.form') }}" class="text-decoration-none">Daftar akun Asesi di sini</a>.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
