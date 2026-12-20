@php
    $isEdit = $template->exists;
    $layoutValue = old('layout', is_array($template->layout) ? json_encode($template->layout, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) : '');
    $paperSizes = ['A4' => 'A4', 'Letter' => 'Letter', 'Legal' => 'Legal'];
    $orientations = ['portrait' => 'Potret', 'landscape' => 'Lanskap'];
@endphp

<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label fw-semibold" for="code">Kode Template</label>
        <input id="code" type="text" name="code" class="form-control @error('code') is-invalid @enderror"
               value="{{ old('code', $template->code) }}" maxlength="50" required
               placeholder="mis. DEFAULT">
        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-8">
        <label class="form-label fw-semibold" for="name">Nama Template</label>
        <input id="name" type="text" name="name" class="form-control @error('name') is-invalid @enderror"
               value="{{ old('name', $template->name) }}" maxlength="150" required>
        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold" for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="2" maxlength="2000"
                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $template->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label fw-semibold" for="label">Label Dokumen</label>
        <input id="label" type="text" name="label" class="form-control @error('label') is-invalid @enderror"
               value="{{ old('label', $template->label ?: config('sim_serti.certificate_pdf_label', 'DRAFT TEMPLATE')) }}"
               maxlength="100" required>
        @error('label') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">Contoh: DRAFT TEMPLATE. Jangan mengklaim dokumen resmi BNSP bila belum tersedia.</div>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold" for="paper_size">Ukuran Kertas</label>
        <select id="paper_size" name="paper_size" class="form-select @error('paper_size') is-invalid @enderror" required>
            @foreach ($paperSizes as $value => $text)
                <option value="{{ $value }}" @selected(old('paper_size', $template->paper_size ?: 'A4') === $value)>{{ $text }}</option>
            @endforeach
        </select>
        @error('paper_size') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold" for="orientation">Orientasi</label>
        <select id="orientation" name="orientation" class="form-select @error('orientation') is-invalid @enderror" required>
            @foreach ($orientations as $value => $text)
                <option value="{{ $value }}" @selected(old('orientation', $template->orientation ?: 'portrait') === $value)>{{ $text }}</option>
            @endforeach
        </select>
        @error('orientation') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    @if ($isEdit)
        <div class="col-md-4">
            <label class="form-label fw-semibold" for="background">Ganti Latar Template (opsional)</label>
            <input id="background" type="file" name="background" accept=".jpg,.jpeg,.png,.webp"
                   class="form-control @error('background') is-invalid @enderror">
            @error('background') <div class="invalid-feedback">{{ $message }}</div> @enderror
            @if ($template->background_path)
                <div class="form-text">Latar tersimpan: <code>{{ $template->background_path }}</code></div>
            @endif
        </div>
    @else
        <div class="col-md-4">
            <label class="form-label fw-semibold" for="background">Latar Template (opsional)</label>
            <input id="background" type="file" name="background" accept=".jpg,.jpeg,.png,.webp"
                   class="form-control @error('background') is-invalid @enderror">
            @error('background') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    @endif

    <div class="col-md-4">
        <label class="form-label fw-semibold" for="version">Versi Awal (opsional)</label>
        <input id="version" type="text" name="version" class="form-control @error('version') is-invalid @enderror"
               value="{{ old('version', $template->version ?? '1.0') }}" maxlength="20" placeholder="1.0">
        @error('version') <div class="invalid-feedback">{{ $message }}</div> @enderror
        @if ($isEdit)
            <div class="form-text">Diabaikan saat mengubah template; versi naik otomatis bila isi berubah.</div>
        @endif
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold" for="is_active">Status</label>
        <select id="is_active" name="is_active" class="form-select @error('is_active') is-invalid @enderror">
            <option value="1" @selected((string) old('is_active', $template->is_active ?? true) === '1')>Aktif</option>
            <option value="0" @selected((string) old('is_active', $template->is_active ?? true) === '0')>Nonaktif</option>
        </select>
        @error('is_active') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold" for="layout">Tata Letak (JSON, opsional)</label>
        <textarea id="layout" name="layout" rows="4" class="form-control font-monospace @error('layout') is-invalid @enderror"
                  placeholder='{"margin_top":"20mm"}'>{{ $layoutValue }}</textarea>
        @error('layout') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">Harus berupa objek JSON yang valid atau dikosongkan.</div>
    </div>
</div>
