@php
    $tuk = $tuk ?? null;
    $editing = isset($tuk) && $tuk;
    $value = function (string $field, string $default = '') use ($editing, $tuk) {
        return old($field, $editing ? ($tuk->{$field} ?? $default) : $default);
    };
    $dateValue = function (string $field) use ($editing, $tuk) {
        $current = $editing ? $tuk->{$field} : null;

        return old($field, $current ? $current->format('Y-m-d') : '');
    };
@endphp

<div class="row g-3">
    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0">Identitas TUK</h2>
    </div>

    <div class="col-md-8">
        <label for="name" class="form-label fw-semibold">Nama TUK <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
               value="{{ $value('name') }}" required maxlength="255">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="code" class="form-label fw-semibold">Kode TUK</label>
        <input type="text" class="form-control font-monospace @error('code') is-invalid @enderror" id="code" name="code"
               value="{{ $value('code') }}" maxlength="50" autocomplete="off">
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Opsional. Kosongkan agar kode dibuat otomatis.</div>
    </div>

    <div class="col-md-6">
        <label for="type" class="form-label fw-semibold">Jenis TUK</label>
        <select class="form-select @error('type') is-invalid @enderror" id="type" name="type">
            <option value="">Pilih jenis TUK</option>
            @foreach ($types as $key => $label)
                <option value="{{ $key }}" @selected((string) $value('type') === (string) $key)>{{ $label }}</option>
            @endforeach
        </select>
        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label fw-semibold">Mitra Induk <span class="text-danger">*</span></label>
        @if ($editing)
            <input type="text" class="form-control" value="{{ $tuk->mitra?->name ?? '-' }}" disabled>
            <div class="form-text">Relasi mitra tidak dapat diubah setelah TUK dibuat.</div>
        @else
            <select class="form-select @error('mitra_id') is-invalid @enderror" id="mitra_id" name="mitra_id" required>
                <option value="">Pilih mitra</option>
                @foreach ($mitraOptions as $mitra)
                    <option value="{{ $mitra->id }}" @selected((string) old('mitra_id') === (string) $mitra->id)>
                        {{ $mitra->name }} ({{ $mitra->code }})
                    </option>
                @endforeach
            </select>
            @error('mitra_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text">Hanya mitra yang belum memiliki TUK yang ditampilkan.</div>
        @endif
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
        <label for="capacity" class="form-label fw-semibold">Kapasitas Peserta</label>
        <input type="number" class="form-control @error('capacity') is-invalid @enderror" id="capacity" name="capacity"
               value="{{ $value('capacity') }}" min="1" max="100000">
        @error('capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0 mt-2">Kontak dan Penanggung Jawab</h2>
    </div>

    <div class="col-md-6">
        <label for="phone" class="form-label fw-semibold">Telepon TUK</label>
        <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone"
               value="{{ $value('phone') }}" maxlength="30">
        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="email" class="form-label fw-semibold">Email TUK</label>
        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
               value="{{ $value('email') }}" maxlength="150">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="contact_person" class="form-label fw-semibold">Nama Penanggung Jawab</label>
        <input type="text" class="form-control @error('contact_person') is-invalid @enderror" id="contact_person" name="contact_person"
               value="{{ $value('contact_person') }}" maxlength="150">
        @error('contact_person')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="contact_position" class="form-label fw-semibold">Jabatan Penanggung Jawab</label>
        <input type="text" class="form-control @error('contact_position') is-invalid @enderror" id="contact_position" name="contact_position"
               value="{{ $value('contact_position') }}" maxlength="100">
        @error('contact_position')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="contact_phone" class="form-label fw-semibold">Telepon Penanggung Jawab</label>
        <input type="text" class="form-control @error('contact_phone') is-invalid @enderror" id="contact_phone" name="contact_phone"
               value="{{ $value('contact_phone') }}" maxlength="30">
        @error('contact_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="contact_email" class="form-label fw-semibold">Email Penanggung Jawab</label>
        <input type="email" class="form-control @error('contact_email') is-invalid @enderror" id="contact_email" name="contact_email"
               value="{{ $value('contact_email') }}" maxlength="150">
        @error('contact_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0 mt-2">Masa Berlaku dan Catatan</h2>
    </div>

    <div class="col-md-6">
        <label for="valid_from" class="form-label fw-semibold">Tanggal Mulai Berlaku</label>
        <input type="date" class="form-control @error('valid_from') is-invalid @enderror" id="valid_from" name="valid_from"
               value="{{ $dateValue('valid_from') }}">
        @error('valid_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="valid_until" class="form-label fw-semibold">Tanggal Akhir Berlaku</label>
        <input type="date" class="form-control @error('valid_until') is-invalid @enderror" id="valid_until" name="valid_until"
               value="{{ $dateValue('valid_until') }}">
        @error('valid_until')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Tidak boleh lebih awal dari tanggal mulai berlaku.</div>
    </div>

    <div class="col-12">
        <label for="notes" class="form-label fw-semibold">Catatan</label>
        <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3"
                  maxlength="2000">{{ $value('notes') }}</textarea>
        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
