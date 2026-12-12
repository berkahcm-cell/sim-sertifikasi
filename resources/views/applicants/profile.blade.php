@extends('layouts.app')

@section('title', 'Profil Asesi')

@section('page-header')
    <x-page-header title="Profil Asesi" subtitle="Lengkapi data pribadi dan kontak sebelum mendaftar sertifikasi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Profil Asesi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('registrations.my.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-clipboard-plus me-1"></i> Pendaftaran Saya
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if ($missingFields !== [])
        <div class="alert alert-warning d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div>
                <div class="fw-semibold">Profil belum lengkap.</div>
                <div class="small">Field yang masih perlu dilengkapi: {{ implode(', ', $missingFields) }}.</div>
            </div>
        </div>
    @else
        <div class="alert alert-success d-flex gap-2" role="status">
            <i class="bi bi-check-circle-fill mt-1"></i>
            <div class="small">Profil Anda sudah lengkap dan siap digunakan untuk mendaftar sertifikasi.</div>
        </div>
    @endif

    <form method="POST" action="{{ route('applicant.profile.update') }}">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card sim-card">
                    <div class="card-header">Data Pribadi</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $applicant->name) }}" required maxlength="150">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="nik" class="form-label fw-semibold">NIK <span class="text-danger">*</span></label>
                                <input type="text" inputmode="numeric" class="form-control @error('nik') is-invalid @enderror" id="nik" name="nik" value="{{ old('nik', $applicant->nik) }}" required maxlength="16" pattern="[0-9]{16}">
                                @error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="birth_place" class="form-label fw-semibold">Tempat Lahir <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('birth_place') is-invalid @enderror" id="birth_place" name="birth_place" value="{{ old('birth_place', $applicant->birth_place) }}" required maxlength="100">
                                @error('birth_place')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="birth_date" class="form-label fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('birth_date') is-invalid @enderror" id="birth_date" name="birth_date" value="{{ old('birth_date', $applicant->birth_date?->format('Y-m-d')) }}" required>
                                @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="gender" class="form-label fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select class="form-select @error('gender') is-invalid @enderror" id="gender" name="gender" required>
                                    <option value="">Pilih</option>
                                    <option value="L" @selected(old('gender', $applicant->gender) === 'L')>Laki-laki</option>
                                    <option value="P" @selected(old('gender', $applicant->gender) === 'P')>Perempuan</option>
                                </select>
                                @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label for="address" class="form-label fw-semibold">Alamat <span class="text-danger">*</span></label>
                                <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="2" required maxlength="500">{{ old('address', $applicant->address) }}</textarea>
                                @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="province" class="form-label fw-semibold">Provinsi <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('province') is-invalid @enderror" id="province" name="province" value="{{ old('province', $applicant->province) }}" required maxlength="100">
                                @error('province')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="city" class="form-label fw-semibold">Kabupaten/Kota <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('city') is-invalid @enderror" id="city" name="city" value="{{ old('city', $applicant->city) }}" required maxlength="100">
                                @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="district" class="form-label fw-semibold">Kecamatan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('district') is-invalid @enderror" id="district" name="district" value="{{ old('district', $applicant->district) }}" required maxlength="100">
                                @error('district')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="village" class="form-label fw-semibold">Kelurahan/Desa <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('village') is-invalid @enderror" id="village" name="village" value="{{ old('village', $applicant->village) }}" required maxlength="100">
                                @error('village')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="postal_code" class="form-label fw-semibold">Kode Pos</label>
                                <input type="text" inputmode="numeric" class="form-control @error('postal_code') is-invalid @enderror" id="postal_code" name="postal_code" value="{{ old('postal_code', $applicant->postal_code) }}" maxlength="5">
                                @error('postal_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card sim-card mt-3">
                    <div class="card-header">Kontak, Pendidikan, dan Pekerjaan</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="phone" class="form-label fw-semibold">Nomor Telepon/WhatsApp <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $applicant->phone) }}" required maxlength="30">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $applicant->email) }}" required maxlength="150">
                                <div class="form-text">Email login tidak berubah otomatis. Hubungi admin jika perlu mengganti email login.</div>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="education_level" class="form-label fw-semibold">Pendidikan Terakhir <span class="text-danger">*</span></label>
                                <select class="form-select @error('education_level') is-invalid @enderror" id="education_level" name="education_level" required>
                                    <option value="">Pilih pendidikan</option>
                                    @foreach ($educationLevels as $value => $label)
                                        <option value="{{ $value }}" @selected(old('education_level', $applicant->education_level) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('education_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="occupation" class="form-label fw-semibold">Pekerjaan</label>
                                <input type="text" class="form-control @error('occupation') is-invalid @enderror" id="occupation" name="occupation" value="{{ old('occupation', $applicant->occupation) }}" maxlength="100">
                                @error('occupation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="institution_name" class="form-label fw-semibold">Instansi/Perusahaan</label>
                                <input type="text" class="form-control @error('institution_name') is-invalid @enderror" id="institution_name" name="institution_name" value="{{ old('institution_name', $applicant->institution_name) }}" maxlength="150">
                                @error('institution_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="position" class="form-label fw-semibold">Jabatan</label>
                                <input type="text" class="form-control @error('position') is-invalid @enderror" id="position" name="position" value="{{ old('position', $applicant->position) }}" maxlength="100">
                                @error('position')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label for="notes" class="form-label fw-semibold">Catatan Tambahan</label>
                                <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="2" maxlength="2000">{{ old('notes', $applicant->notes) }}</textarea>
                                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex flex-wrap justify-content-end gap-2">
                        <a href="{{ route('registrations.my.index') }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Profil
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card sim-card">
                    <div class="card-header">Ringkasan</div>
                    <div class="card-body small">
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Status profil</span>
                            <span class="badge text-bg-{{ $missingFields === [] ? 'success' : 'warning' }}">
                                {{ $missingFields === [] ? 'Lengkap' : 'Belum lengkap' }}
                            </span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">NIK</span>
                            <span class="font-monospace">{{ $applicant->maskedNik() ?? '-' }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Akun login</span>
                            <span>{{ auth()->user()->email }}</span>
                        </div>
                        <hr>
                        <p class="text-muted mb-2">
                            NIK disamarkan pada daftar dan hanya ditampilkan penuh kepada role yang berkepentingan.
                        </p>
                        <a href="{{ route('registrations.my.create') }}" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-clipboard-plus me-1"></i> Mulai Pendaftaran
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
