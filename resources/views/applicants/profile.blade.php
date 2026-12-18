@extends('layouts.app')

@section('title', 'Profil Asesi')

@section('page-header')
    <x-page-header title="Profil Asesi" :subtitle="'Nomor Asesi '.($applicant->applicant_number ?? '-').' • kelola data kontak, pendidikan, dokumen, dan pengajuan perubahan identitas.'">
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
    @if ($applicant->profile_status === \App\Enums\ApplicantProfileStatus::NeedsRevision && $applicant->profile_revision_notes)
        <div class="alert alert-danger d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-octagon-fill mt-1"></i>
            <div>
                <div class="fw-semibold">Profil perlu revisi.</div>
                <div class="small">{{ $applicant->profile_revision_notes }}</div>
            </div>
        </div>
    @endif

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

    @if ($pendingIdentityRequest)
        <div class="alert alert-info d-flex gap-2" role="alert">
            <i class="bi bi-hourglass-split mt-1"></i>
            <div class="small">
                Permintaan perubahan data identitas sedang menunggu review Admin LSP.
                Anda belum dapat mengajukan permintaan identitas baru sampai permintaan ini diproses.
            </div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <form method="POST" action="{{ route('applicant.profile.update') }}">
                @csrf
                @method('PUT')
                <div class="card sim-card mb-3">
                    <div class="card-header">Kontak dan Alamat</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $applicant->email) }}" required maxlength="150">
                                <div class="form-text">Email login tidak berubah otomatis. Hubungi admin jika perlu mengganti email login.</div>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="phone" class="form-label fw-semibold">Nomor Telepon <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $applicant->phone) }}" required maxlength="30">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="whatsapp" class="form-label fw-semibold">Nomor WhatsApp</label>
                                <input type="text" class="form-control @error('whatsapp') is-invalid @enderror" id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $applicant->whatsapp) }}" maxlength="30">
                                @error('whatsapp')<div class="invalid-feedback">{{ $message }}</div>@enderror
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

                <div class="card sim-card mb-3">
                    <div class="card-header">Pendidikan dan Pekerjaan</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="education_level" class="form-label fw-semibold">Pendidikan Terakhir <span class="text-danger">*</span></label>
                                <select class="form-select @error('education_level') is-invalid @enderror" id="education_level" name="education_level" required>
                                    <option value="">Pilih pendidikan</option>
                                    @foreach ($educationLevels as $value => $label)
                                        <option value="{{ $value }}" @selected(old('education_level', $applicant->education_level) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('education_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="program_study" class="form-label fw-semibold">Program Studi</label>
                                <input type="text" class="form-control @error('program_study') is-invalid @enderror" id="program_study" name="program_study" value="{{ old('program_study', $applicant->program_study) }}" maxlength="150">
                                @error('program_study')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="graduation_year" class="form-label fw-semibold">Tahun Lulus</label>
                                <input type="number" inputmode="numeric" min="1950" max="{{ date('Y') }}" class="form-control @error('graduation_year') is-invalid @enderror" id="graduation_year" name="graduation_year" value="{{ old('graduation_year', $applicant->graduation_year) }}">
                                @error('graduation_year')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="diploma_number" class="form-label fw-semibold">Nomor Ijazah (opsional)</label>
                                <input type="text" class="form-control @error('diploma_number') is-invalid @enderror" id="diploma_number" name="diploma_number" value="{{ old('diploma_number', $applicant->diploma_number) }}" maxlength="100">
                                @error('diploma_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="occupation" class="form-label fw-semibold">Pekerjaan</label>
                                <input type="text" class="form-control @error('occupation') is-invalid @enderror" id="occupation" name="occupation" value="{{ old('occupation', $applicant->occupation) }}" maxlength="100">
                                @error('occupation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="employment_status" class="form-label fw-semibold">Status Pekerjaan</label>
                                <select class="form-select @error('employment_status') is-invalid @enderror" id="employment_status" name="employment_status">
                                    <option value="">Tidak diisi</option>
                                    @foreach ($employmentStatuses as $value => $label)
                                        <option value="{{ $value }}" @selected(old('employment_status', $applicant->employment_status) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('employment_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="employment_field" class="form-label fw-semibold">Bidang Pekerjaan</label>
                                <input type="text" class="form-control @error('employment_field') is-invalid @enderror" id="employment_field" name="employment_field" value="{{ old('employment_field', $applicant->employment_field) }}" maxlength="150">
                                @error('employment_field')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="institution_name" class="form-label fw-semibold">Instansi/Perusahaan</label>
                                <input type="text" class="form-control @error('institution_name') is-invalid @enderror" id="institution_name" name="institution_name" value="{{ old('institution_name', $applicant->institution_name) }}" maxlength="150">
                                @error('institution_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="position" class="form-label fw-semibold">Jabatan</label>
                                <input type="text" class="form-control @error('position') is-invalid @enderror" id="position" name="position" value="{{ old('position', $applicant->position) }}" maxlength="100">
                                @error('position')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-8">
                                <label for="company_address" class="form-label fw-semibold">Alamat Perusahaan/Instansi</label>
                                <input type="text" class="form-control @error('company_address') is-invalid @enderror" id="company_address" name="company_address" value="{{ old('company_address', $applicant->company_address) }}" maxlength="500">
                                @error('company_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label for="work_experience" class="form-label fw-semibold">Lama/Pengalaman Kerja</label>
                                <textarea class="form-control @error('work_experience') is-invalid @enderror" id="work_experience" name="work_experience" rows="2" maxlength="1000">{{ old('work_experience', $applicant->work_experience) }}</textarea>
                                @error('work_experience')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
            </form>

            <div class="card sim-card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Pengajuan Perubahan Data Identitas</span>
                    <span class="badge text-bg-light fw-normal">Perlu review Admin LSP</span>
                </div>
                <div class="card-body">
                    <p class="small text-muted">
                        Nama, NIK, tempat/tanggal lahir, jenis kelamin, kewarganegaraan, agama, dan status pernikahan
                        tidak dapat diubah langsung. Ajukan permintaan berikut untuk direview Admin LSP.
                    </p>
                    @if ($pendingIdentityRequest)
                        <div class="alert alert-light border small mb-0">
                            Permintaan terakhir diajukan {{ $pendingIdentityRequest->created_at?->format('d-m-Y H:i') }} dan sedang menunggu review.
                        </div>
                    @else
                        <form method="POST" action="{{ route('applicant.profile.identity.store') }}">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="identity_name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="identity_name" name="name" value="{{ old('name', $applicant->name) }}" required maxlength="150">
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="identity_nik" class="form-label fw-semibold">NIK <span class="text-danger">*</span></label>
                                    <input type="text" inputmode="numeric" class="form-control @error('nik') is-invalid @enderror" id="identity_nik" name="nik" value="{{ old('nik', $applicant->nik) }}" required maxlength="16" pattern="[0-9]{16}">
                                    @error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="identity_birth_place" class="form-label fw-semibold">Tempat Lahir <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('birth_place') is-invalid @enderror" id="identity_birth_place" name="birth_place" value="{{ old('birth_place', $applicant->birth_place) }}" required maxlength="100">
                                    @error('birth_place')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="identity_birth_date" class="form-label fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control @error('birth_date') is-invalid @enderror" id="identity_birth_date" name="birth_date" value="{{ old('birth_date', $applicant->birth_date?->format('Y-m-d')) }}" required>
                                    @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="identity_gender" class="form-label fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                                    <select class="form-select @error('gender') is-invalid @enderror" id="identity_gender" name="gender" required>
                                        <option value="">Pilih</option>
                                        <option value="L" @selected(old('gender', $applicant->gender) === 'L')>Laki-laki</option>
                                        <option value="P" @selected(old('gender', $applicant->gender) === 'P')>Perempuan</option>
                                    </select>
                                    @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="identity_citizenship" class="form-label fw-semibold">Kewarganegaraan <span class="text-danger">*</span></label>
                                    <select class="form-select @error('citizenship') is-invalid @enderror" id="identity_citizenship" name="citizenship" required>
                                        @foreach ($citizenships as $value => $label)
                                            <option value="{{ $value }}" @selected(old('citizenship', $applicant->citizenship ?? 'WNI') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('citizenship')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="identity_religion" class="form-label fw-semibold">Agama (opsional)</label>
                                    <select class="form-select @error('religion') is-invalid @enderror" id="identity_religion" name="religion">
                                        <option value="">Tidak diisi</option>
                                        @foreach ($religions as $value => $label)
                                            <option value="{{ $value }}" @selected(old('religion', $applicant->religion) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('religion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="identity_marital_status" class="form-label fw-semibold">Status Pernikahan (opsional)</label>
                                    <select class="form-select @error('marital_status') is-invalid @enderror" id="identity_marital_status" name="marital_status">
                                        <option value="">Tidak diisi</option>
                                        @foreach ($maritalStatuses as $value => $label)
                                            <option value="{{ $value }}" @selected(old('marital_status', $applicant->marital_status) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('marital_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label for="identity_reason" class="form-label fw-semibold">Alasan Perubahan <span class="text-danger">*</span></label>
                                    <textarea class="form-control @error('reason') is-invalid @enderror" id="identity_reason" name="reason" rows="2" required maxlength="1000">{{ old('reason') }}</textarea>
                                    @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="d-flex justify-content-end mt-3">
                                <button type="submit" class="btn btn-outline-primary">
                                    <i class="bi bi-send me-1"></i> Ajukan Perubahan Identitas
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card sim-card mb-3">
                <div class="card-header">Dokumen Pendukung Privat</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('applicant.profile.documents.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end mb-3">
                        @csrf
                        <div class="col-md-4">
                            <label for="doc_type" class="form-label small fw-semibold">Jenis Dokumen</label>
                            <select class="form-select form-select-sm" id="doc_type" name="type" required>
                                @foreach ($documentTypes as $value => $label)
                                    <option value="{{ $value }}" @selected(old('type', 'ktp') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="doc_file" class="form-label small fw-semibold">Berkas</label>
                            <input type="file" class="form-control form-control-sm @error('file') is-invalid @enderror" id="doc_file" name="file" required>
                            @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-2">
                            <label for="doc_notes" class="form-label small fw-semibold">Catatan</label>
                            <input type="text" class="form-control form-control-sm" id="doc_notes" name="notes" maxlength="1000">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-upload me-1"></i> Unggah</button>
                        </div>
                    </form>
                    <div class="small text-muted mb-2">
                        Format diizinkan: {{ implode(', ', $allowedExtensions) }}. Berkas disimpan privat dan hanya dapat diunduh melalui akun yang berwenang.
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr><th>Jenis</th><th>Berkas</th><th>Versi</th><th>Status</th><th>Waktu</th><th class="text-end">Aksi</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($applicant->documents as $document)
                                    @php
                                        $meta = (array) ($document->metadata ?? []);
                                        $status = (string) ($meta['verification_status'] ?? 'pending');
                                    @endphp
                                    <tr class="{{ ($meta['is_current'] ?? true) ? '' : 'table-light' }}">
                                        <td class="small">{{ $documentTypes[$document->category] ?? $document->category }}</td>
                                        <td class="small">
                                            {{ $document->original_name }}
                                            @if (! ($meta['is_current'] ?? true))
                                                <span class="badge text-bg-secondary">Arsip/Versi Lama</span>
                                            @endif
                                            @if (! empty($meta['notes']))
                                                <div class="text-muted">{{ $meta['notes'] }}</div>
                                            @endif
                                            @if (! empty($meta['verification_notes']))
                                                <div class="text-muted">Catatan verifikasi: {{ $meta['verification_notes'] }}</div>
                                            @endif
                                        </td>
                                        <td class="small">v{{ $meta['version'] ?? 1 }}</td>
                                        <td>
                                            <span class="badge text-bg-{{ $status === 'verified' ? 'success' : ($status === 'rejected' ? 'danger' : 'warning') }}">
                                                {{ ['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak'][$status] ?? $status }}
                                            </span>
                                        </td>
                                        <td class="small">{{ $document->created_at?->format('d-m-Y H:i') }}</td>
                                        <td class="text-end">
                                            <div class="d-flex flex-wrap gap-1 justify-content-end">
                                                <a href="{{ route('applicant.profile.documents.download', $document->id) }}" class="btn btn-sm btn-outline-secondary" title="Unduh">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                                @if ($meta['is_current'] ?? true)
                                                    <form method="POST" action="{{ route('applicant.profile.documents.archive', $document->id) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="Arsipkan" onclick="return confirm('Arsipkan dokumen ini?');">
                                                            <i class="bi bi-archive"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted py-3">Belum ada dokumen diunggah.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card sim-card mb-3">
                <div class="card-header">Permintaan &amp; Riwayat Perubahan Identitas</div>
                <div class="card-body">
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Diajukan</th><th>Status</th><th>Alasan</th><th>Catatan Review</th><th>Direview</th></tr></thead>
                            <tbody>
                                @forelse ($applicant->identityChangeRequests as $item)
                                    <tr>
                                        <td class="small">{{ $item->created_at?->format('d-m-Y H:i') }}</td>
                                        <td><span class="badge text-bg-{{ $item->status->tone() }}">{{ $item->status->label() }}</span></td>
                                        <td class="small">{{ $item->reason ?: '-' }}</td>
                                        <td class="small">{{ $item->review_notes ?: '-' }}</td>
                                        <td class="small">{{ $item->reviewed_at?->format('d-m-Y H:i') ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada permintaan perubahan identitas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="small fw-semibold text-muted mb-1">Riwayat Perubahan Identitas (NIK disamarkan)</div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Waktu</th><th>Aksi</th><th>Field</th><th>Catatan</th></tr></thead>
                            <tbody>
                                @forelse ($applicant->identityChangeHistories as $hist)
                                    <tr>
                                        <td class="small">{{ $hist->created_at?->format('d-m-Y H:i') }}</td>
                                        <td class="small">{{ $hist->action }}</td>
                                        <td class="small">{{ implode(', ', (array) ($hist->changed_fields ?? [])) ?: '-' }}</td>
                                        <td class="small">{{ $hist->notes ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada riwayat perubahan identitas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card sim-card mb-3">
                <div class="card-header">Riwayat Sertifikasi</div>
                <div class="card-body">
                    <p class="small text-muted">Data berikut diambil langsung dari transaksi pendaftaran, asesmen, keputusan, pembayaran, dan sertifikat.</p>
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr><th>Pendaftaran</th><th>Skema</th><th>Status</th><th>APL-01</th><th>APL-02</th><th>Jadwal</th><th>Asesmen</th><th>Keputusan</th><th>Pembayaran</th><th>Sertifikat</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($history['registrations'] as $row)
                                    <tr>
                                        <td class="small font-monospace">{{ $row['registration_number'] }}<div class="text-muted">{{ $row['registered_at'] ?? '' }}</div></td>
                                        <td class="small">{{ $row['scheme'] ?? '-' }}</td>
                                        <td class="small">{{ $row['status'] ?? '-' }}</td>
                                        <td class="small">{{ $row['apl01_status'] ?? '-' }}</td>
                                        <td class="small">{{ $row['apl02_status'] ?? '-' }}</td>
                                        <td class="small">{{ $row['schedule_date'] ?? '-' }}</td>
                                        <td class="small">{{ $row['assessment_status'] ?? '-' }}<div class="text-muted">{{ $row['assessment_result'] ?? '' }}</div></td>
                                        <td class="small">{{ $row['decision_status'] ?? '-' }}</td>
                                        <td class="small">{{ $row['payment_status'] ?? '-' }}</td>
                                        <td class="small">{{ $row['latest_certificate_effective'] ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="10" class="text-center text-muted py-3">Belum ada riwayat pendaftaran sertifikasi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($history['certificates'] !== [])
                        <div class="small fw-semibold text-muted mb-1">Sertifikat</div>
                        <div class="table-responsive mb-3">
                            <table class="table table-sm align-middle mb-0">
                                <thead><tr><th>Nomor</th><th>Skema</th><th>Status Efektif</th><th>Terbit</th><th>Berlaku Sampai</th></tr></thead>
                                <tbody>
                                    @foreach ($history['certificates'] as $cert)
                                        <tr>
                                            <td class="small font-monospace">{{ $cert['certificate_number'] }}</td>
                                            <td class="small">{{ $cert['scheme_name'] ?? '-' }}</td>
                                            <td class="small"><span class="badge text-bg-{{ $cert['effective_status'] === 'active' ? 'success' : (in_array($cert['effective_status'], ['revoked', 'expired'], true) ? 'danger' : 'warning') }}">{{ $cert['effective_label'] }}</span></td>
                                            <td class="small">{{ $cert['issued_at'] ?? '-' }}</td>
                                            <td class="small">{{ $cert['valid_until'] ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    <div class="small fw-semibold text-muted mb-1">Linimasa</div>
                    @forelse ($history['timeline'] as $item)
                        <div class="d-flex gap-3 border-bottom py-1 small">
                            <span class="text-muted text-nowrap" style="min-width:130px">{{ $item['date'] ?? '-' }}</span>
                            <span>{{ $item['label'] }}</span>
                        </div>
                    @empty
                        <div class="text-muted small">Belum ada linimasa transaksi.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sim-card mb-3">
                <div class="card-header">Ringkasan Profil</div>
                <div class="card-body small">
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Nomor asesi</span>
                        <span class="font-monospace">{{ $applicant->applicant_number ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Status profil</span>
                        <span class="badge text-bg-{{ $applicant->profile_status?->tone() ?? 'secondary' }}">{{ $applicant->profile_status?->label() ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Kelengkapan</span>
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
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Diverifikasi</span>
                        <span>{{ $applicant->profile_verified_at?->format('d-m-Y H:i') ?? '-' }}</span>
                    </div>
                    <hr>
                    <p class="text-muted mb-2">
                        NIK disamarkan pada daftar, riwayat, dan audit log. Perubahan data identitas harus melalui review Admin LSP.
                    </p>
                    <a href="{{ route('registrations.my.create') }}" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-clipboard-plus me-1"></i> Mulai Pendaftaran
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
