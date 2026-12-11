@php
    $unit = $unit ?? null;
    $editing = (bool) $unit;
    $lockedIdentity = $editing && $unit->hasOperationalHistory();
    $value = function (string $field, string $default = '') use ($editing, $unit) {
        return old($field, $editing ? ($unit->{$field} ?? $default) : $default);
    };
    $statusValue = old('status', $editing ? ($unit->status?->value ?? 'aktif') : 'aktif');
@endphp

<div class="row g-3">
    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0">Identitas Unit Kompetensi</h2>
    </div>

    <div class="col-md-6">
        <label for="scheme_id" class="form-label fw-semibold">Skema Sertifikasi <span class="text-danger">*</span></label>
        <select class="form-select @error('scheme_id') is-invalid @enderror" id="scheme_id" name="scheme_id"
                required @disabled($lockedIdentity)>
            <option value="">Pilih skema</option>
            @foreach ($schemes as $scheme)
                <option value="{{ $scheme->id }}" @selected((int) $value('scheme_id') === $scheme->id)>
                    {{ $scheme->code }} - {{ $scheme->name }}
                </option>
            @endforeach
        </select>
        @if ($lockedIdentity)
            <input type="hidden" name="scheme_id" value="{{ $unit->scheme_id }}">
            <div class="form-text text-warning">Skema tidak dapat diubah karena unit sudah digunakan dalam proses sertifikasi.</div>
        @endif
        @error('scheme_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label for="code" class="form-label fw-semibold">Kode Unit <span class="text-danger">*</span></label>
        <input type="text" class="form-control font-monospace @error('code') is-invalid @enderror" id="code" name="code"
               value="{{ $value('code') }}" required maxlength="50" autocomplete="off" @readonly($lockedIdentity)>
        @if ($lockedIdentity)
            <input type="hidden" name="code" value="{{ $unit->code }}">
            <div class="form-text text-warning">Kode unit terkunci karena sudah dipakai.</div>
        @else
            <div class="form-text">Kode unik, contoh: J.620100.005.02.</div>
        @endif
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label for="sort_order" class="form-label fw-semibold">Urutan</label>
        <input type="number" class="form-control @error('sort_order') is-invalid @enderror" id="sort_order" name="sort_order"
               value="{{ $value('sort_order') }}" min="0" max="9999" placeholder="Otomatis">
        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label for="title" class="form-label fw-semibold">Judul Unit <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title"
               value="{{ $value('title') }}" required maxlength="255">
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label fw-semibold">Deskripsi Unit</label>
        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description"
                  rows="3" maxlength="5000">{{ $value('description') }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0 mt-2">Standar dan Referensi Asesmen</h2>
    </div>

    <div class="col-md-8">
        <label for="standard_reference" class="form-label fw-semibold">Standar Kompetensi</label>
        <input type="text" class="form-control @error('standard_reference') is-invalid @enderror" id="standard_reference"
               name="standard_reference" value="{{ $value('standard_reference') }}" maxlength="255"
               placeholder="Contoh: SKKNI Nomor ...">
        @error('standard_reference')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="standard_version" class="form-label fw-semibold">Versi Standar</label>
        <input type="text" class="form-control @error('standard_version') is-invalid @enderror" id="standard_version"
               name="standard_version" value="{{ $value('standard_version') }}" maxlength="50" placeholder="2018">
        @error('standard_version')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label for="assessment_reference" class="form-label fw-semibold">Referensi Asesmen</label>
        <textarea class="form-control @error('assessment_reference') is-invalid @enderror" id="assessment_reference"
                  name="assessment_reference" rows="3" maxlength="5000"
                  placeholder="Metode, jenis bukti, atau referensi dokumen yang disarankan. Bukan hasil penilaian.">{{ $value('assessment_reference') }}</textarea>
        @error('assessment_reference')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Catatan ini bersifat referensi, bukan hasil asesmen aktual.</div>
    </div>

    <div class="col-md-4">
        <label for="status" class="form-label fw-semibold">Status</label>
        <select class="form-select @error('status') is-invalid @enderror" id="status" name="status">
            @foreach ($statuses as $key => $label)
                <option value="{{ $key }}" @selected($statusValue === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Unit nonaktif tetap menyimpan elemen dan KUK untuk referensi historis.</div>
    </div>
</div>
