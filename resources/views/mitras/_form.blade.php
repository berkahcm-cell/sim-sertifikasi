@php
    $editing = isset($mitra) && $mitra;
    $value = function (string $field, string $default = '') use ($editing, $mitra) {
        return old($field, $editing ? ($mitra->{$field} ?? $default) : $default);
    };
    $dateValue = function (string $field) use ($editing, $mitra) {
        $current = $editing ? $mitra->{$field} : null;

        return old($field, $current ? $current->format('Y-m-d') : '');
    };
@endphp

<div class="row g-3">
    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0">Identitas Lembaga</h2>
    </div>

    <div class="col-md-4">
        <label for="code" class="form-label fw-semibold">Kode Mitra</label>
        <input type="text" class="form-control font-monospace @error('code') is-invalid @enderror" id="code" name="code"
               value="{{ $value('code') }}" maxlength="50" autocomplete="off">
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Opsional. Kosongkan agar kode dibuat otomatis.</div>
    </div>

    <div class="col-md-8">
        <label for="name" class="form-label fw-semibold">Nama Mitra <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
               value="{{ $value('name') }}" required maxlength="255">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-8">
        <label for="legal_name" class="form-label fw-semibold">Nama Legal Lembaga</label>
        <input type="text" class="form-control @error('legal_name') is-invalid @enderror" id="legal_name" name="legal_name"
               value="{{ $value('legal_name') }}" maxlength="255">
        @error('legal_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="institution_type" class="form-label fw-semibold">Jenis Lembaga</label>
        <select class="form-select @error('institution_type') is-invalid @enderror" id="institution_type" name="institution_type">
            <option value="">Pilih jenis lembaga</option>
            @foreach ($institutionTypes as $key => $label)
                <option value="{{ $key }}" @selected((string) $value('institution_type') === (string) $key)>{{ $label }}</option>
            @endforeach
        </select>
        @error('institution_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0 mt-2">Alamat</h2>
    </div>

    <div class="col-12">
        <label for="address" class="form-label fw-semibold">Alamat Jalan</label>
        <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="2"
                  maxlength="1000">{{ $value('address') }}</textarea>
        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="province" class="form-label fw-semibold">Provinsi</label>
        <input type="text" class="form-control @error('province') is-invalid @enderror" id="province" name="province"
               value="{{ $value('province') }}" maxlength="100">
        @error('province')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="city" class="form-label fw-semibold">Kabupaten / Kota</label>
        <input type="text" class="form-control @error('city') is-invalid @enderror" id="city" name="city"
               value="{{ $value('city') }}" maxlength="100">
        @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="district" class="form-label fw-semibold">Kecamatan</label>
        <input type="text" class="form-control @error('district') is-invalid @enderror" id="district" name="district"
               value="{{ $value('district') }}" maxlength="100">
        @error('district')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="village" class="form-label fw-semibold">Kelurahan / Desa</label>
        <input type="text" class="form-control @error('village') is-invalid @enderror" id="village" name="village"
               value="{{ $value('village') }}" maxlength="100">
        @error('village')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="postal_code" class="form-label fw-semibold">Kode Pos</label>
        <input type="text" class="form-control @error('postal_code') is-invalid @enderror" id="postal_code" name="postal_code"
               value="{{ $value('postal_code') }}" maxlength="10" inputmode="numeric">
        @error('postal_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="website" class="form-label fw-semibold">Website</label>
        <input type="url" class="form-control @error('website') is-invalid @enderror" id="website" name="website"
               value="{{ $value('website') }}" maxlength="150" placeholder="https://contoh.ac.id">
        @error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0 mt-2">Kontak dan PIC</h2>
    </div>

    <div class="col-md-6">
        <label for="phone" class="form-label fw-semibold">Telepon Lembaga</label>
        <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone"
               value="{{ $value('phone') }}" maxlength="30">
        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="email" class="form-label fw-semibold">Email Lembaga</label>
        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
               value="{{ $value('email') }}" maxlength="150">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="contact_person" class="form-label fw-semibold">Nama PIC</label>
        <input type="text" class="form-control @error('contact_person') is-invalid @enderror" id="contact_person" name="contact_person"
               value="{{ $value('contact_person') }}" maxlength="150">
        @error('contact_person')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="contact_position" class="form-label fw-semibold">Jabatan PIC</label>
        <input type="text" class="form-control @error('contact_position') is-invalid @enderror" id="contact_position" name="contact_position"
               value="{{ $value('contact_position') }}" maxlength="100">
        @error('contact_position')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="contact_phone" class="form-label fw-semibold">Telepon PIC</label>
        <input type="text" class="form-control @error('contact_phone') is-invalid @enderror" id="contact_phone" name="contact_phone"
               value="{{ $value('contact_phone') }}" maxlength="30">
        @error('contact_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="contact_email" class="form-label fw-semibold">Email PIC</label>
        <input type="email" class="form-control @error('contact_email') is-invalid @enderror" id="contact_email" name="contact_email"
               value="{{ $value('contact_email') }}" maxlength="150">
        @error('contact_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0 mt-2">Pimpinan dan Legalitas</h2>
    </div>

    <div class="col-md-6">
        <label for="leader_name" class="form-label fw-semibold">Nama Pimpinan</label>
        <input type="text" class="form-control @error('leader_name') is-invalid @enderror" id="leader_name" name="leader_name"
               value="{{ $value('leader_name') }}" maxlength="150">
        @error('leader_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="leader_position" class="form-label fw-semibold">Jabatan Pimpinan</label>
        <input type="text" class="form-control @error('leader_position') is-invalid @enderror" id="leader_position" name="leader_position"
               value="{{ $value('leader_position') }}" maxlength="100">
        @error('leader_position')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="legal_number" class="form-label fw-semibold">Nomor Legalitas</label>
        <input type="text" class="form-control @error('legal_number') is-invalid @enderror" id="legal_number" name="legal_number"
               value="{{ $value('legal_number') }}" maxlength="100">
        @error('legal_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="legal_date" class="form-label fw-semibold">Tanggal Legalitas</label>
        <input type="date" class="form-control @error('legal_date') is-invalid @enderror" id="legal_date" name="legal_date"
               value="{{ $dateValue('legal_date') }}">
        @error('legal_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0 mt-2">Kerja Sama</h2>
    </div>

    <div class="col-md-6">
        <label for="cooperation_started_at" class="form-label fw-semibold">Tanggal Mulai Kerja Sama</label>
        <input type="date" class="form-control @error('cooperation_started_at') is-invalid @enderror" id="cooperation_started_at"
               name="cooperation_started_at" value="{{ $dateValue('cooperation_started_at') }}">
        @error('cooperation_started_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="cooperation_ended_at" class="form-label fw-semibold">Tanggal Akhir Kerja Sama</label>
        <input type="date" class="form-control @error('cooperation_ended_at') is-invalid @enderror" id="cooperation_ended_at"
               name="cooperation_ended_at" value="{{ $dateValue('cooperation_ended_at') }}">
        @error('cooperation_ended_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Tidak boleh lebih awal dari tanggal mulai kerja sama.</div>
    </div>

    <div class="col-12">
        <label for="notes" class="form-label fw-semibold">Catatan</label>
        <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3"
                  maxlength="2000">{{ $value('notes') }}</textarea>
        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
