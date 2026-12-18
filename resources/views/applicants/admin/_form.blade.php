@php
    $applicant = $applicant ?? null;
    $isEdit = $applicant !== null;
    $identityLocked = $identityLocked ?? false;
@endphp

@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i> Periksa kembali data yang diisi.</div>
        <ul class="mb-0 ps-4 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (! $isEdit)
    <div class="card sim-card mb-3">
        <div class="card-header">Mode Akun</div>
        <div class="card-body">
            <div class="row g-3">
                @foreach ([
                    'without_account' => 'Profil tanpa akun (diizinkan oleh konfigurasi)',
                    'with_account' => 'Buat akun Asesi baru sekaligus profil',
                    'link_account' => 'Tautkan ke akun yang sudah ada',
                ] as $value => $label)
                    <div class="col-lg-4">
                        <div class="form-check border rounded p-3 h-100">
                            <input class="form-check-input" type="radio" name="account_mode" id="account_mode_{{ $value }}"
                                   value="{{ $value }}" @checked(old('account_mode', 'without_account') === $value)>
                            <label class="form-check-label fw-semibold" for="account_mode_{{ $value }}">{{ $label }}</label>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="row g-3 mt-1">
                <div class="col-md-4">
                    <label for="user_id" class="form-label fw-semibold">Akun Tertaut (mode tautkan)</label>
                    <select class="form-select @error('user_id') is-invalid @enderror" id="user_id" name="user_id">
                        <option value="">Pilih akun</option>
                        @foreach ($linkableUsers as $user)
                            <option value="{{ $user->id }}" @selected((string) old('user_id') === (string) $user->id)>
                                {{ $user->name }} ({{ $user->email }})
                            </option>
                        @endforeach
                    </select>
                    @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="username" class="form-label fw-semibold">Username (mode buat akun)</label>
                    <input type="text" class="form-control @error('username') is-invalid @enderror" id="username" name="username"
                           value="{{ old('username') }}" maxlength="50" autocomplete="off">
                    @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="password" class="form-label fw-semibold">Password (mode buat akun)</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password"
                           autocomplete="new-password">
                    <input type="password" class="form-control mt-2 @error('password') is-invalid @enderror" name="password_confirmation"
                           placeholder="Konfirmasi password" autocomplete="new-password">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>
@endif

<div class="card sim-card mb-3">
    <div class="card-header">Data Identitas</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                       value="{{ old('name', $applicant?->name) }}" required maxlength="150" @readonly($identityLocked)>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="nik" class="form-label fw-semibold">NIK <span class="text-danger">*</span></label>
                <input type="text" inputmode="numeric" class="form-control @error('nik') is-invalid @enderror" id="nik" name="nik"
                       value="{{ old('nik', $applicant?->nik) }}" required maxlength="16" pattern="[0-9]{16}" @readonly($identityLocked)>
                @error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="birth_place" class="form-label fw-semibold">Tempat Lahir <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('birth_place') is-invalid @enderror" id="birth_place" name="birth_place"
                       value="{{ old('birth_place', $applicant?->birth_place) }}" required maxlength="100" @readonly($identityLocked)>
                @error('birth_place')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="birth_date" class="form-label fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                <input type="date" class="form-control @error('birth_date') is-invalid @enderror" id="birth_date" name="birth_date"
                       value="{{ old('birth_date', $applicant?->birth_date?->format('Y-m-d')) }}" required @readonly($identityLocked)>
                @error('birth_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="gender" class="form-label fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                <select class="form-select @error('gender') is-invalid @enderror" id="gender" name="gender" required @if ($identityLocked) tabindex="-1" style="pointer-events:none;background:#e9ecef" @endif>
                    <option value="">Pilih</option>
                    <option value="L" @selected(old('gender', $applicant?->gender) === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('gender', $applicant?->gender) === 'P')>Perempuan</option>
                </select>
                @error('gender')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="citizenship" class="form-label fw-semibold">Kewarganegaraan <span class="text-danger">*</span></label>
                <select class="form-select @error('citizenship') is-invalid @enderror" id="citizenship" name="citizenship" required @if ($identityLocked) tabindex="-1" style="pointer-events:none;background:#e9ecef" @endif>
                    @foreach ($citizenships as $value => $label)
                        <option value="{{ $value }}" @selected(old('citizenship', $applicant?->citizenship ?? 'WNI') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('citizenship')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="religion" class="form-label fw-semibold">Agama (opsional)</label>
                <select class="form-select @error('religion') is-invalid @enderror" id="religion" name="religion" @if ($identityLocked) tabindex="-1" style="pointer-events:none;background:#e9ecef" @endif>
                    <option value="">Tidak diisi</option>
                    @foreach ($religions as $value => $label)
                        <option value="{{ $value }}" @selected(old('religion', $applicant?->religion) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('religion')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="marital_status" class="form-label fw-semibold">Status Pernikahan (opsional)</label>
                <select class="form-select @error('marital_status') is-invalid @enderror" id="marital_status" name="marital_status" @if ($identityLocked) tabindex="-1" style="pointer-events:none;background:#e9ecef" @endif>
                    <option value="">Tidak diisi</option>
                    @foreach ($maritalStatuses as $value => $label)
                        <option value="{{ $value }}" @selected(old('marital_status', $applicant?->marital_status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('marital_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
</div>

<div class="card sim-card mb-3">
    <div class="card-header">Kontak dan Alamat</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                       value="{{ old('email', $applicant?->email) }}" required maxlength="150">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="phone" class="form-label fw-semibold">Nomor Telepon <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone"
                       value="{{ old('phone', $applicant?->phone) }}" required maxlength="30">
                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="whatsapp" class="form-label fw-semibold">Nomor WhatsApp</label>
                <input type="text" class="form-control @error('whatsapp') is-invalid @enderror" id="whatsapp" name="whatsapp"
                       value="{{ old('whatsapp', $applicant?->whatsapp) }}" maxlength="30">
                @error('whatsapp')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label for="address" class="form-label fw-semibold">Alamat <span class="text-danger">*</span></label>
                <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="2" required maxlength="500">{{ old('address', $applicant?->address) }}</textarea>
                @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="province" class="form-label fw-semibold">Provinsi <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('province') is-invalid @enderror" id="province" name="province"
                       value="{{ old('province', $applicant?->province) }}" required maxlength="100">
                @error('province')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="city" class="form-label fw-semibold">Kabupaten/Kota <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('city') is-invalid @enderror" id="city" name="city"
                       value="{{ old('city', $applicant?->city) }}" required maxlength="100">
                @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="district" class="form-label fw-semibold">Kecamatan <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('district') is-invalid @enderror" id="district" name="district"
                       value="{{ old('district', $applicant?->district) }}" required maxlength="100">
                @error('district')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="village" class="form-label fw-semibold">Kelurahan/Desa <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('village') is-invalid @enderror" id="village" name="village"
                       value="{{ old('village', $applicant?->village) }}" required maxlength="100">
                @error('village')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="postal_code" class="form-label fw-semibold">Kode Pos</label>
                <input type="text" inputmode="numeric" class="form-control @error('postal_code') is-invalid @enderror" id="postal_code" name="postal_code"
                       value="{{ old('postal_code', $applicant?->postal_code) }}" maxlength="5">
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
                        <option value="{{ $value }}" @selected(old('education_level', $applicant?->education_level) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('education_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="program_study" class="form-label fw-semibold">Program Studi</label>
                <input type="text" class="form-control @error('program_study') is-invalid @enderror" id="program_study" name="program_study"
                       value="{{ old('program_study', $applicant?->program_study) }}" maxlength="150">
                @error('program_study')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="graduation_year" class="form-label fw-semibold">Tahun Lulus</label>
                <input type="number" inputmode="numeric" min="1950" max="{{ date('Y') }}" class="form-control @error('graduation_year') is-invalid @enderror" id="graduation_year" name="graduation_year"
                       value="{{ old('graduation_year', $applicant?->graduation_year) }}">
                @error('graduation_year')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="diploma_number" class="form-label fw-semibold">Nomor Ijazah (opsional)</label>
                <input type="text" class="form-control @error('diploma_number') is-invalid @enderror" id="diploma_number" name="diploma_number"
                       value="{{ old('diploma_number', $applicant?->diploma_number) }}" maxlength="100">
                @error('diploma_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label for="occupation" class="form-label fw-semibold">Pekerjaan</label>
                <input type="text" class="form-control @error('occupation') is-invalid @enderror" id="occupation" name="occupation"
                       value="{{ old('occupation', $applicant?->occupation) }}" maxlength="100">
                @error('occupation')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="employment_status" class="form-label fw-semibold">Status Pekerjaan</label>
                <select class="form-select @error('employment_status') is-invalid @enderror" id="employment_status" name="employment_status">
                    <option value="">Tidak diisi</option>
                    @foreach ($employmentStatuses as $value => $label)
                        <option value="{{ $value }}" @selected(old('employment_status', $applicant?->employment_status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('employment_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="employment_field" class="form-label fw-semibold">Bidang Pekerjaan</label>
                <input type="text" class="form-control @error('employment_field') is-invalid @enderror" id="employment_field" name="employment_field"
                       value="{{ old('employment_field', $applicant?->employment_field) }}" maxlength="150">
                @error('employment_field')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="institution_name" class="form-label fw-semibold">Instansi/Perusahaan</label>
                <input type="text" class="form-control @error('institution_name') is-invalid @enderror" id="institution_name" name="institution_name"
                       value="{{ old('institution_name', $applicant?->institution_name) }}" maxlength="150">
                @error('institution_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label for="position" class="form-label fw-semibold">Jabatan</label>
                <input type="text" class="form-control @error('position') is-invalid @enderror" id="position" name="position"
                       value="{{ old('position', $applicant?->position) }}" maxlength="100">
                @error('position')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-8">
                <label for="company_address" class="form-label fw-semibold">Alamat Perusahaan/Instansi</label>
                <input type="text" class="form-control @error('company_address') is-invalid @enderror" id="company_address" name="company_address"
                       value="{{ old('company_address', $applicant?->company_address) }}" maxlength="500">
                @error('company_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label for="work_experience" class="form-label fw-semibold">Lama/Pengalaman Kerja</label>
                <textarea class="form-control @error('work_experience') is-invalid @enderror" id="work_experience" name="work_experience" rows="2" maxlength="1000">{{ old('work_experience', $applicant?->work_experience) }}</textarea>
                @error('work_experience')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label for="notes" class="form-label fw-semibold">Catatan Tambahan</label>
                <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="2" maxlength="2000">{{ old('notes', $applicant?->notes) }}</textarea>
                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            @if ($isEdit)
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                               @checked(old('is_active', $applicant?->is_active ? '1' : '0') === '1')>
                        <label class="form-check-label fw-semibold" for="is_active">Profil aktif</label>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
