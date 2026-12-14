@extends('layouts.app')

@section('title', 'Isi Formulir APL-01')

@section('page-header')
    <x-page-header title="Isi Formulir APL-01" subtitle="Lengkapi data bertahap. Simpan draf kapan saja sebelum mengajukan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pendaftaran Saya', 'url' => route('registrations.my.index')],
                ['label' => 'APL-01', 'url' => route('apl01.my.show', ['registration' => $registration])],
                ['label' => 'Isi Formulir'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('apl01.my.show', ['registration' => $registration]) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <a href="{{ route('apl01.my.preview', ['registration' => $registration]) }}" class="btn btn-outline-primary">
                <i class="bi bi-eye me-1"></i> Pratinjau
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $value = fn (string $path, mixed $default = null) => old($path, data_get($form->data, $path, $default));
        $personalValue = fn (string $key, mixed $default = null) => $value('personal.'.$key, $default);
        $employmentValue = fn (string $key, mixed $default = null) => $value('employment.'.$key, $default);
        $error = fn (string $key) => $errors->first($key);
    @endphp

    @if ($missingFields !== [])
        <div class="alert alert-warning">
            <div class="fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i> Masih ada data yang perlu dilengkapi</div>
            <div class="small">{{ implode(', ', $missingFields) }}.</div>
        </div>
    @endif

    @if ($form->status === \App\Enums\FormStatus::Revision && $form->review_notes)
        <div class="alert alert-warning">
            <div class="fw-semibold"><i class="bi bi-arrow-repeat me-1"></i> Catatan revisi Admin LSP</div>
            <div class="small">{{ $form->review_notes }}</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-semibold"><i class="bi bi-x-octagon-fill me-1"></i> Periksa kembali isian berikut</div>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="alert alert-light border small">
        <i class="bi bi-info-circle me-1"></i>
        Data pendaftaran bersifat baca-saja. Nomor formulir <span class="font-monospace fw-semibold">{{ $form->displayNumber() }}</span>
        terhubung permanen dengan pendaftaran <span class="font-monospace">{{ $registration->displayNumber() }}</span>.
    </div>

    <form method="POST" action="{{ route('apl01.my.update', ['registration' => $registration]) }}" id="apl01-form">
        @csrf
        @method('PUT')

        <div class="card sim-card mb-3">
            <div class="card-header">1. Informasi Pendaftaran</div>
            <div class="card-body">
                <div class="row g-3 small">
                    <div class="col-md-4">
                        <div class="text-muted">Nomor Pendaftaran</div>
                        <div class="fw-semibold font-monospace">{{ $registration->displayNumber() }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">Tanggal Pendaftaran</div>
                        <div class="fw-semibold">{{ $registration->registered_at?->format('d-m-Y') ?? '-' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted">Status Pendaftaran</div>
                        <x-registration-status :status="$registration->status" />
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted">Skema Sertifikasi</div>
                        <div class="fw-semibold">{{ $registration->scheme?->name }}</div>
                        <div class="text-muted font-monospace">{{ $registration->scheme?->code }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted">Mitra</div>
                        <div class="fw-semibold">{{ $registration->mitra?->name ?? '-' }}</div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted">TUK</div>
                        <div class="fw-semibold">{{ $registration->tuk?->name ?? '-' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card sim-card mb-3">
            <div class="card-header">2. Data Pribadi Asesi</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="personal-name">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @if ($error('personal.name')) is-invalid @endif" id="personal-name" name="personal[name]" value="{{ $personalValue('name') }}" maxlength="150">
                        @if ($error('personal.name'))<div class="invalid-feedback">{{ $error('personal.name') }}</div>@endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="personal-nik">NIK / Nomor Identitas <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @if ($error('personal.nik')) is-invalid @endif" id="personal-nik" name="personal[nik]" value="{{ $personalValue('nik') }}" maxlength="32">
                        @if ($error('personal.nik'))<div class="invalid-feedback">{{ $error('personal.nik') }}</div>@endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="personal-birth-place">Tempat Lahir <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="personal-birth-place" name="personal[birth_place]" value="{{ $personalValue('birth_place') }}" maxlength="100">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="personal-birth-date">Tanggal Lahir <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @if ($error('personal.birth_date')) is-invalid @endif" id="personal-birth-date" name="personal[birth_date]" value="{{ $personalValue('birth_date') }}">
                        @if ($error('personal.birth_date'))<div class="invalid-feedback">{{ $error('personal.birth_date') }}</div>@endif
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="personal-gender">Jenis Kelamin <span class="text-danger">*</span></label>
                        <select class="form-select" id="personal-gender" name="personal[gender]">
                            <option value="">Pilih</option>
                            <option value="L" @selected($personalValue('gender') === 'L')>Laki-laki</option>
                            <option value="P" @selected($personalValue('gender') === 'P')>Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="personal-phone">Nomor Telepon <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="personal-phone" name="personal[phone]" value="{{ $personalValue('phone') }}" maxlength="30">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="personal-email">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control @if ($error('personal.email')) is-invalid @endif" id="personal-email" name="personal[email]" value="{{ $personalValue('email') }}" maxlength="150">
                        @if ($error('personal.email'))<div class="invalid-feedback">{{ $error('personal.email') }}</div>@endif
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="personal-address">Alamat Rumah <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="personal-address" name="personal[address]" rows="2" maxlength="500">{{ $personalValue('address') }}</textarea>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="personal-province">Provinsi <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="personal-province" name="personal[province]" value="{{ $personalValue('province') }}" maxlength="100">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="personal-city">Kabupaten/Kota <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="personal-city" name="personal[city]" value="{{ $personalValue('city') }}" maxlength="100">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="personal-district">Kecamatan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="personal-district" name="personal[district]" value="{{ $personalValue('district') }}" maxlength="100">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="personal-village">Kelurahan/Desa <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="personal-village" name="personal[village]" value="{{ $personalValue('village') }}" maxlength="100">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="personal-postal-code">Kode Pos</label>
                        <input type="text" class="form-control" id="personal-postal-code" name="personal[postal_code]" value="{{ $personalValue('postal_code') }}" maxlength="10">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="personal-education-level">Pendidikan Terakhir <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="personal-education-level" name="personal[education_level]" value="{{ $personalValue('education_level') }}" maxlength="50">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="personal-education-institution">Nama Institusi Pendidikan</label>
                        <input type="text" class="form-control" id="personal-education-institution" name="personal[education_institution]" value="{{ $personalValue('education_institution') }}" maxlength="150">
                    </div>
                </div>
            </div>
        </div>

        <div class="card sim-card mb-3">
            <div class="card-header">3. Data Pekerjaan</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="employment-status">Status Pekerjaan <span class="text-danger">*</span></label>
                        <select class="form-select" id="employment-status" name="employment[status]">
                            <option value="">Pilih status</option>
                            @foreach ($employmentStatuses as $key => $label)
                                <option value="{{ $key }}" @selected($employmentValue('status') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12" data-employment-fields>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="employment-company-name">Nama Perusahaan/Instansi</label>
                                <input type="text" class="form-control" id="employment-company-name" name="employment[company_name]" value="{{ $employmentValue('company_name') }}" maxlength="150">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="employment-position">Jabatan</label>
                                <input type="text" class="form-control" id="employment-position" name="employment[position]" value="{{ $employmentValue('position') }}" maxlength="100">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold" for="employment-company-address">Alamat Perusahaan</label>
                                <textarea class="form-control" id="employment-company-address" name="employment[company_address]" rows="2" maxlength="500">{{ $employmentValue('company_address') }}</textarea>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold" for="employment-company-phone">Telepon Perusahaan</label>
                                <input type="text" class="form-control" id="employment-company-phone" name="employment[company_phone]" value="{{ $employmentValue('company_phone') }}" maxlength="30">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold" for="employment-company-email">Email Perusahaan</label>
                                <input type="email" class="form-control @if ($error('employment.company_email')) is-invalid @endif" id="employment-company-email" name="employment[company_email]" value="{{ $employmentValue('company_email') }}" maxlength="150">
                                @if ($error('employment.company_email'))<div class="invalid-feedback">{{ $error('employment.company_email') }}</div>@endif
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold" for="employment-business-field">Bidang Usaha</label>
                                <input type="text" class="form-control" id="employment-business-field" name="employment[business_field]" value="{{ $employmentValue('business_field') }}" maxlength="150">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold" for="employment-years-worked">Lama Bekerja (tahun)</label>
                                <input type="number" class="form-control @if ($error('employment.years_worked')) is-invalid @endif" id="employment-years-worked" name="employment[years_worked]" value="{{ $employmentValue('years_worked') }}" min="0" max="80">
                                @if ($error('employment.years_worked'))<div class="invalid-feedback">{{ $error('employment.years_worked') }}</div>@endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card sim-card mb-3">
            <div class="card-header">4. Tujuan Permohonan Sertifikasi</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="purpose">Tujuan <span class="text-danger">*</span></label>
                        <select class="form-select @if ($error('purpose')) is-invalid @endif" id="purpose" name="purpose">
                            <option value="">Pilih tujuan</option>
                            @foreach ($purposes as $key => $label)
                                <option value="{{ $key }}" @selected($value('purpose') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @if ($error('purpose'))<div class="invalid-feedback">{{ $error('purpose') }}</div>@endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="purpose-other">Tujuan Lainnya</label>
                        <input type="text" class="form-control @if ($error('purpose_other')) is-invalid @endif" id="purpose-other" name="purpose_other" value="{{ $value('purpose_other') }}" maxlength="200">
                        @if ($error('purpose_other'))<div class="invalid-feedback">{{ $error('purpose_other') }}</div>@endif
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between gap-2 mb-4">
            <a href="{{ route('apl01.my.show', ['registration' => $registration]) }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-circle me-1"></i> Batal
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> Simpan Draf
            </button>
        </div>
    </form>

    <div class="card sim-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>5. Persyaratan Administrasi</span>
            <span class="badge text-bg-light fw-normal">{{ $requirements->count() }} persyaratan</span>
        </div>
        <div class="card-body">
            @forelse ($requirements as $requirement)
                @php($document = $documents->get($requirement->id))
                <div class="border rounded-3 p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div class="small">
                            <div class="fw-semibold">
                                {{ $requirement->name }}
                                @if ($requirement->is_required)
                                    <span class="badge text-bg-danger ms-1">Wajib</span>
                                @else
                                    <span class="badge text-bg-light text-dark ms-1">Opsional</span>
                                @endif
                            </div>
                            @if ($requirement->description)
                                <div class="text-muted">{{ $requirement->description }}</div>
                            @endif
                            <div class="text-muted">Format: {{ strtoupper($requirement->mimesList()) }} &middot; Maks. {{ number_format($requirement->maxFileSizeKb() / 1024, 1) }} MB</div>
                        </div>
                        <div class="text-end small">
                            @if ($document)
                                <span class="badge text-bg-{{ $document->status->badgeClass() }}">{{ $document->status->label() }}</span>
                            @else
                                <span class="badge text-bg-secondary">Belum diunggah</span>
                            @endif
                        </div>
                    </div>

                    @if ($document)
                        <div class="d-flex flex-wrap align-items-center gap-2 mt-3 small">
                            <span class="font-monospace">{{ $document->original_name }}</span>
                            <span class="text-muted">v{{ $document->version }}</span>
                            <a href="{{ route('apl01.my.documents.preview', ['registration' => $registration, 'document' => $document->id]) }}" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener">
                                <i class="bi bi-eye"></i> Pratinjau
                            </a>
                            <a href="{{ route('apl01.my.documents.download', ['registration' => $registration, 'document' => $document->id]) }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-download"></i> Unduh
                            </a>
                            <form method="POST" action="{{ route('apl01.my.documents.destroy', ['registration' => $registration, 'document' => $document->id]) }}" onsubmit="return confirm('Hapus dokumen ini dari draf?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button>
                            </form>
                        </div>

                        @if ($document->latestVerification?->notes)
                            <div class="alert alert-{{ $document->status === \App\Enums\DocumentStatus::Valid ? 'light' : 'warning' }} border py-2 px-3 small mt-2 mb-0">
                                <span class="fw-semibold">Catatan verifikasi dokumen:</span>
                                {{ $document->latestVerification->notes }}
                                <span class="text-muted">({{ $document->latestVerification->verified_at?->format('d-m-Y H:i') }})</span>
                            </div>
                        @endif
                    @endif

                    <form method="POST" action="{{ route('apl01.my.documents.store', ['registration' => $registration]) }}" enctype="multipart/form-data" class="row g-2 align-items-end mt-2">
                        @csrf
                        <input type="hidden" name="requirement_id" value="{{ $requirement->id }}">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold" for="document-{{ $requirement->id }}">{{ $document ? 'Ganti dokumen' : 'Unggah dokumen' }}</label>
                            <input type="file" class="form-control form-control-sm @if ($error('document')) is-invalid @endif" id="document-{{ $requirement->id }}" name="document" required accept=".pdf,.jpg,.jpeg,.png">
                            @if ($error('document'))<div class="invalid-feedback">{{ $error('document') }}</div>@endif
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-sm btn-outline-primary w-100">
                                <i class="bi bi-upload me-1"></i> {{ $document ? 'Ganti' : 'Unggah' }}
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="text-muted small">Belum ada persyaratan administrasi untuk skema ini. Hubungi Admin LSP bila persyaratan seharusnya tersedia.</div>
            @endforelse
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header">6. Pernyataan dan Pengajuan</div>
        <div class="card-body">
            <p class="small text-muted">{{ $statement }}</p>
            <p class="small text-muted mb-3">
                Pernyataan ini bukan tanda tangan elektronik tersertifikasi. Versi pernyataan
                <span class="font-monospace">{{ config('sim_serti.apl01_statement_version') }}</span>
                dicatat saat formulir diajukan.
            </p>

            @if ($missingFields !== [])
                <div class="alert alert-warning small mb-3">
                    Lengkapi {{ implode(', ', $missingFields) }} sebelum mengajukan formulir.
                </div>
            @endif

            <form method="POST" action="{{ route('apl01.my.submit', ['registration' => $registration]) }}">
                @csrf
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" value="1" id="agreement" name="agreement" required>
                    <label class="form-check-label small" for="agreement">
                        Saya menyatakan data yang saya sampaikan benar dan menyetujui pernyataan di atas.
                    </label>
                </div>
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-send me-1"></i> Ajukan Formulir APL-01
                </button>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const status = document.getElementById('employment-status');
                const fields = document.querySelector('[data-employment-fields]');

                if (!status || !fields) {
                    return;
                }

                const toggle = function () {
                    const active = ['employed', 'self_employed', 'other'].includes(status.value);
                    fields.classList.toggle('d-none', !active);
                };

                status.addEventListener('change', toggle);
                toggle();
            });
        </script>
    @endpush
@endsection
