@php
    $signerRows = array_values((array) ($signers ?? []));
    $signerSlots = max(2, min(4, count($signerRows) + 1));
    for ($i = count($signerRows); $i < 4; $i++) {
        $signerRows[$i] = ['label' => '', 'name' => '', 'title' => ''];
    }
    $isActive = (bool) old('is_active', $template->exists ? $template->is_active : true);
@endphp

<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="card sim-card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-card-list me-1"></i> Identitas Template</div>
            <div class="card-body row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold" for="tpl-code">Kode Template <span class="text-danger">*</span></label>
                    <input type="text" id="tpl-code" name="code" class="form-control text-uppercase @error('code') is-invalid @enderror"
                           value="{{ old('code', $template->code) }}" maxlength="30" required pattern="[A-Za-z0-9][A-Za-z0-9_\-]{1,29}">
                    <div class="form-text">Huruf/angka, 2-30 karakter.</div>
                    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-8">
                    <label class="form-label fw-semibold" for="tpl-name">Nama Template <span class="text-danger">*</span></label>
                    <input type="text" id="tpl-name" name="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $template->name) }}" maxlength="150" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12 col-md-5">
                    <label class="form-label fw-semibold" for="tpl-document-type">Jenis Dokumen <span class="text-danger">*</span></label>
                    <select id="tpl-document-type" name="document_type" class="form-select @error('document_type') is-invalid @enderror" required>
                        <option value="">Pilih jenis...</option>
                        @foreach ($typeOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('document_type', $template->document_type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('document_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label fw-semibold" for="tpl-version">Versi</label>
                    <input type="number" id="tpl-version" name="version" min="1" max="999" class="form-control @error('version') is-invalid @enderror"
                           value="{{ old('version', $template->version ?? 1) }}">
                    @error('version')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6 col-md-4">
                    <label class="form-label fw-semibold" for="tpl-orientation">Orientasi A4 <span class="text-danger">*</span></label>
                    <select id="tpl-orientation" name="orientation" class="form-select @error('orientation') is-invalid @enderror" required>
                        <option value="portrait" @selected(old('orientation', $template->orientation ?? 'portrait') === 'portrait')>Potret (Portrait)</option>
                        <option value="landscape" @selected(old('orientation', $template->orientation ?? 'portrait') === 'landscape')>Lanskap (Landscape)</option>
                    </select>
                    @error('orientation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <input type="hidden" name="is_active" value="0">
                    <div class="form-check form-switch">
                        <input type="checkbox" id="tpl-is-active" name="is_active" value="1" class="form-check-input" @checked($isActive)>
                        <label class="form-check-label fw-semibold" for="tpl-is-active">Aktifkan template ini</label>
                    </div>
                    <div class="form-text">Satu jenis dokumen hanya memiliki satu template aktif. Mengaktifkan template ini menonaktifkan template aktif lain untuk jenis yang sama.</div>
                </div>
            </div>
        </div>

        <div class="card sim-card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-textarea-t me-1"></i> Kop, Header, dan Footer</div>
            <div class="card-body row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold" for="tpl-header-title">Nama Organisasi / Header</label>
                    <input type="text" id="tpl-header-title" name="header_title" class="form-control @error('header_title') is-invalid @enderror"
                           value="{{ old('header_title', $template->header_title) }}" maxlength="200" placeholder="LSP Komsindo">
                    @error('header_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold" for="tpl-header-subtitle">Alamat / Subjudul Kop</label>
                    <input type="text" id="tpl-header-subtitle" name="header_subtitle" class="form-control @error('header_subtitle') is-invalid @enderror"
                           value="{{ old('header_subtitle', $template->header_subtitle) }}" maxlength="300">
                    @error('header_subtitle')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" for="tpl-kop-text">Teks Kop Tambahan</label>
                    <textarea id="tpl-kop-text" name="kop_text" rows="3" class="form-control @error('kop_text') is-invalid @enderror" maxlength="1000">{{ old('kop_text', $template->kop_text) }}</textarea>
                    @error('kop_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" for="tpl-header-html">Header HTML (opsional)</label>
                    <textarea id="tpl-header-html" name="header_html" rows="2" class="form-control @error('header_html') is-invalid @enderror" maxlength="4000" placeholder="&lt;div&gt;...&lt;/div&gt;">{{ old('header_html', $template->header_html) }}</textarea>
                    <div class="form-text">Ditampilkan sebagai teks polos, tidak dieksekusi sebagai HTML.</div>
                    @error('header_html')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" for="tpl-footer-text">Teks Footer</label>
                    <textarea id="tpl-footer-text" name="footer_text" rows="3" class="form-control @error('footer_text') is-invalid @enderror" maxlength="1000">{{ old('footer_text', $template->footer_text) }}</textarea>
                    @error('footer_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card sim-card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-pen me-1"></i> Konfigurasi Penandatangan</div>
            <div class="card-body">
                <div class="alert alert-secondary small py-2">
                    Maksimal 4 kolom penandatangan. Tanda tangan tidak dipalsukan; nama dapat dikosongkan untuk diisi manual.
                </div>
                @for ($i = 0; $i < 4; $i++)
                    <div class="border rounded-3 p-3 mb-2">
                        <div class="fw-semibold small mb-2">Penandatangan {{ $i + 1 }}</div>
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label small" for="signer-label-{{ $i }}">Label</label>
                                <input type="text" id="signer-label-{{ $i }}" name="signer_config[{{ $i }}][label]" class="form-control form-control-sm"
                                       value="{{ old('signer_config.'.$i.'.label', $signerRows[$i]['label'] ?? '') }}" maxlength="120" placeholder="Contoh: Asesor Penanggung Jawab">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small" for="signer-name-{{ $i }}">Nama</label>
                                <input type="text" id="signer-name-{{ $i }}" name="signer_config[{{ $i }}][name]" class="form-control form-control-sm"
                                       value="{{ old('signer_config.'.$i.'.name', $signerRows[$i]['name'] ?? '') }}" maxlength="150">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small" for="signer-title-{{ $i }}">Jabatan</label>
                                <input type="text" id="signer-title-{{ $i }}" name="signer_config[{{ $i }}][title]" class="form-control form-control-sm"
                                       value="{{ old('signer_config.'.$i.'.title', $signerRows[$i]['title'] ?? '') }}" maxlength="150">
                            </div>
                        </div>
                    </div>
                @endfor
                @error('signer_config')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
</div>
