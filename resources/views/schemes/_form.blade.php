@php
    $scheme = $scheme ?? null;
    $editing = (bool) $scheme;
    $value = function (string $field, string $default = '') use ($editing, $scheme) {
        return old($field, $editing ? ($scheme->{$field} ?? $default) : $default);
    };
    $dateValue = function (string $field) use ($editing, $scheme) {
        $current = $editing ? $scheme->{$field} : null;

        return old($field, $current ? $current->format('Y-m-d') : '');
    };
@endphp

<div class="row g-3">
    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0">Identitas Skema</h2>
    </div>

    <div class="col-md-8">
        <label for="name" class="form-label fw-semibold">Nama Skema <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
               value="{{ $value('name') }}" required maxlength="255">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="code" class="form-label fw-semibold">Kode Skema <span class="text-danger">*</span></label>
        <input type="text" class="form-control font-monospace @error('code') is-invalid @enderror" id="code" name="code"
               value="{{ $value('code') }}" required maxlength="50" autocomplete="off">
        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Gunakan kode resmi LSP. Kode harus unik.</div>
    </div>

    <div class="col-md-4">
        <label for="type" class="form-label fw-semibold">Jenis / Kategori Skema</label>
        <select class="form-select @error('type') is-invalid @enderror" id="type" name="type">
            <option value="">Pilih jenis skema</option>
            @foreach ($types as $key => $label)
                <option value="{{ $key }}" @selected((string) $value('type') === (string) $key)>{{ $label }}</option>
            @endforeach
        </select>
        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Daftar jenis dapat disesuaikan setelah dikonfirmasi LSP.</div>
    </div>

    <div class="col-md-4">
        <label for="version" class="form-label fw-semibold">Versi Skema</label>
        @if ($editing)
            <input type="text" class="form-control font-monospace" value="{{ $scheme->version }}" disabled>
            <div class="form-text">Versi hanya berubah melalui aksi Buat Versi Baru.</div>
        @else
            <input type="text" class="form-control font-monospace @error('version') is-invalid @enderror" id="version" name="version"
                   value="{{ $value('version', '1.0') }}" maxlength="20" placeholder="1.0">
            @error('version')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @endif
    </div>

    <div class="col-md-4">
        <label for="document_number" class="form-label fw-semibold">Nomor Dokumen / Penetapan</label>
        <input type="text" class="form-control @error('document_number') is-invalid @enderror" id="document_number"
               name="document_number" value="{{ $value('document_number') }}" maxlength="100">
        @error('document_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Isi sesuai dokumen resmi bila tersedia.</div>
    </div>

    <div class="col-12">
        <label for="description" class="form-label fw-semibold">Deskripsi / Tujuan Skema</label>
        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description"
                  rows="3" maxlength="5000">{{ $value('description') }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label for="requirements" class="form-label fw-semibold">Persyaratan Skema</label>
        <textarea class="form-control @error('requirements') is-invalid @enderror" id="requirements" name="requirements"
                  rows="3" maxlength="5000">{{ $value('requirements') }}</textarea>
        @error('requirements')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0 mt-2">Masa Berlaku dan Peninjauan</h2>
    </div>

    <div class="col-md-4">
        <label for="effective_from" class="form-label fw-semibold">Tanggal Mulai Berlaku</label>
        <input type="date" class="form-control @error('effective_from') is-invalid @enderror" id="effective_from"
               name="effective_from" value="{{ $dateValue('effective_from') }}">
        @error('effective_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="effective_until" class="form-label fw-semibold">Tanggal Akhir Berlaku</label>
        <input type="date" class="form-control @error('effective_until') is-invalid @enderror" id="effective_until"
               name="effective_until" value="{{ $dateValue('effective_until') }}">
        @error('effective_until')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Tidak boleh lebih awal dari tanggal mulai berlaku.</div>
    </div>

    <div class="col-md-4">
        <label for="review_date" class="form-label fw-semibold">Tanggal Peninjauan</label>
        <input type="date" class="form-control @error('review_date') is-invalid @enderror" id="review_date"
               name="review_date" value="{{ $dateValue('review_date') }}">
        @error('review_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <h2 class="h6 text-uppercase text-muted border-bottom pb-2 mb-0 mt-2">Catatan Internal</h2>
    </div>

    <div class="col-12">
        <label for="notes" class="form-label fw-semibold">Catatan</label>
        <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3"
                  maxlength="2000">{{ $value('notes') }}</textarea>
        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">Catatan internal tidak ditampilkan sebagai informasi publik skema.</div>
    </div>
</div>
