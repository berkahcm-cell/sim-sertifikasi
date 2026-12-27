@extends('layouts.guest')

@section('title', 'Pendaftaran Akun Asesi')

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
                                    <i class="bi bi-person-plus fs-5"></i>
                                </span>
                                <div>
                                    <h1 class="h5 fw-bold mb-0">Pendaftaran Akun Asesi</h1>
                                    <p class="small text-muted mb-0">Buat akun untuk mengakses layanan SIM-SERTI KOMSINDO.</p>
                                </div>
                            </div>

                            <div class="alert alert-info small">
                                <i class="bi bi-info-circle me-1"></i>
                                Pendaftaran akun ini <strong>bukan</strong> pendaftaran sertifikasi. Setelah email diverifikasi,
                                Anda dapat mendaftar skema sertifikasi melalui menu pendaftaran di akun Anda.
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

                            <form method="POST" action="{{ route('register.asesi.store') }}" novalidate>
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
                                               value="{{ old('name') }}" required maxlength="150" autocomplete="name">
                                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="nik" class="form-label fw-semibold">NIK <span class="text-danger">*</span></label>
                                        <input type="text" inputmode="numeric" class="form-control @error('nik') is-invalid @enderror" id="nik" name="nik"
                                               value="{{ old('nik') }}" required pattern="\d{16}" maxlength="16" placeholder="16 digit NIK">
                                        @error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="birth_place" class="form-label fw-semibold">Tempat Lahir <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('birth_place') is-invalid @enderror" id="birth_place" name="birth_place"
                                               value="{{ old('birth_place') }}" required maxlength="100">
                                        @error('birth_place')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="birth_date" class="form-label fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control @error('birth_date') is-invalid @enderror" id="birth_date" name="birth_date"
                                               value="{{ old('birth_date') }}" required max="{{ now()->subDay()->format('Y-m-d') }}">
                                        @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="gender" class="form-label fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                                        <select class="form-select @error('gender') is-invalid @enderror" id="gender" name="gender" required>
                                            <option value="">— Pilih —</option>
                                            <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                                            <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                                        </select>
                                        @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
                                    Setelah mendaftar, kami mengirim tautan verifikasi ke email Anda. Akun baru dibuat
                                    setelah email berhasil diverifikasi.
                                </p>

                                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                                    <i class="bi bi-envelope-check me-1"></i> Daftar dan Kirim Verifikasi Email
                                </button>
                            </form>

                            <div class="d-flex flex-wrap justify-content-between gap-2 mt-4 small">
                                <a href="{{ route('register.asesi.status') }}" class="text-decoration-none">Cek status pendaftaran</a>
                                <a href="{{ route('login') }}" class="text-decoration-none">Sudah punya akun? Masuk</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
