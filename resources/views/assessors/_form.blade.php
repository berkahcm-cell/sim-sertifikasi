@php
    $editing = isset($assessor) && $assessor;
    $value = function (string $field, string $default = '') use ($editing, $assessor) {
        return old($field, $editing ? ($assessor->{$field} ?? $default) : $default);
    };
    $dateValue = function (string $field) use ($editing, $assessor) {
        $current = $editing ? $assessor->{$field} : null;

        return old($field, $current ? $current->format('Y-m-d') : '');
    };
@endphp

<div class="row g-3">
    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0">Identitas Asesor</h2>
    </div>

    <div class="col-md-8">
        <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
               value="{{ $value('name') }}" required maxlength="255">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="title" class="form-label fw-semibold">Gelar</label>
        <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title"
               value="{{ $value('title') }}" maxlength="100" placeholder="Contoh: S.Kom., M.T.">
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="registration_number" class="form-label fw-semibold">Nomor Registrasi Asesor <span class="text-danger">*</span></label>
        <input type="text" class="form-control font-monospace @error('registration_number') is-invalid @enderror"
               id="registration_number" name="registration_number" value="{{ $value('registration_number') }}"
               required maxlength="50">
        @error('registration_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="national_id" class="form-label fw-semibold">NIK / Nomor Identitas</label>
        <input type="text" class="form-control font-monospace @error('national_id') is-invalid @enderror"
               id="national_id" name="national_id" value="{{ $value('national_id') }}" maxlength="32" inputmode="numeric">
        @error('national_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="user_id" class="form-label fw-semibold">Akun Pengguna</label>
        <select class="form-select @error('user_id') is-invalid @enderror" id="user_id" name="user_id">
            <option value="">Tidak dihubungkan</option>
            @foreach ($userOptions as $user)
                <option value="{{ $user->id }}" @selected((string) $value('user_id') === (string) $user->id)>
                    {{ $user->name }} ({{ $user->email }})
                </option>
            @endforeach
        </select>
        @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Akun ini dipakai asesor untuk masuk dan melihat penugasan pada sprint berikutnya.</div>
    </div>

    <div class="col-md-6">
        <label for="email" class="form-label fw-semibold">Email</label>
        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
               value="{{ $value('email') }}" maxlength="150">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="phone" class="form-label fw-semibold">Nomor Telepon</label>
        <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone"
               value="{{ $value('phone') }}" maxlength="30">
        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label for="address" class="form-label fw-semibold">Alamat</label>
        <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="2"
                  maxlength="1000">{{ $value('address') }}</textarea>
        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0 mt-2">Relasi Mitra dan TUK</h2>
    </div>

    <div class="col-md-6">
        <label for="mitra_id" class="form-label fw-semibold">Mitra</label>
        <select class="form-select @error('mitra_id') is-invalid @enderror" id="mitra_id" name="mitra_id">
            <option value="">Tidak terikat mitra</option>
            @foreach ($mitraOptions as $mitra)
                <option value="{{ $mitra->id }}" @selected((string) $value('mitra_id') === (string) $mitra->id)>
                    {{ $mitra->name }} ({{ $mitra->code }})
                </option>
            @endforeach
        </select>
        @error('mitra_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="tuk_id" class="form-label fw-semibold">TUK</label>
        <select class="form-select @error('tuk_id') is-invalid @enderror" id="tuk_id" name="tuk_id">
            <option value="">Tidak terikat TUK</option>
            @foreach ($tukOptions as $tuk)
                <option value="{{ $tuk->id }}" @selected((string) $value('tuk_id') === (string) $tuk->id)>
                    {{ $tuk->name }} - {{ $tuk->mitra?->name ?? 'Tanpa mitra' }}
                </option>
            @endforeach
        </select>
        @error('tuk_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Bila TUK dipilih tanpa mitra, mitra akan mengikuti TUK tersebut.</div>
    </div>

    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0 mt-2">Sertifikasi dan Masa Berlaku</h2>
    </div>

    <div class="col-md-4">
        <label for="certificate_number" class="form-label fw-semibold">Nomor Sertifikat Asesor</label>
        <input type="text" class="form-control font-monospace @error('certificate_number') is-invalid @enderror"
               id="certificate_number" name="certificate_number" value="{{ $value('certificate_number') }}" maxlength="100">
        @error('certificate_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="certified_at" class="form-label fw-semibold">Tanggal Sertifikasi</label>
        <input type="date" class="form-control @error('certified_at') is-invalid @enderror" id="certified_at"
               name="certified_at" value="{{ $dateValue('certified_at') }}">
        @error('certified_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="certificate_expires_at" class="form-label fw-semibold">Sertifikat Berlaku Sampai</label>
        <input type="date" class="form-control @error('certificate_expires_at') is-invalid @enderror"
               id="certificate_expires_at" name="certificate_expires_at" value="{{ $dateValue('certificate_expires_at') }}">
        @error('certificate_expires_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    @unless ($editing)
        <div class="col-md-4">
            <label for="status" class="form-label fw-semibold">Status Awal</label>
            <select class="form-select @error('status') is-invalid @enderror" id="status" name="status">
                @foreach ($statuses as $statusValue => $statusLabel)
                    <option value="{{ $statusValue }}" @selected(old('status', 'active') === $statusValue)>{{ $statusLabel }}</option>
                @endforeach
            </select>
            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endunless

    <div class="col-12">
        <label for="notes" class="form-label fw-semibold">Catatan Internal</label>
        <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3"
                  maxlength="2000">{{ $value('notes') }}</textarea>
        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Catatan ini hanya terlihat oleh pengguna yang berwenang.</div>
    </div>
</div>
