@php
    $selectedMitra = old('mitra_id', $schedule->mitra_id ?? '');
    $selectedTuk = old('tuk_id', $schedule->tuk_id ?? '');
    $selectedScheme = old('scheme_id', $schedule->scheme_id ?? '');
    $selectedVersion = old('scheme_version_id', $schedule->scheme_version_id ?? '');
@endphp

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card sim-card">
            <div class="card-header">Informasi Jadwal</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="title" class="form-label fw-semibold">Nama / Judul Jadwal</label>
                        <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title"
                               value="{{ old('title', $schedule->title) }}" placeholder="Contoh: Asesmen Skema Operator Produksi Batch 1">
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="scheme_id" class="form-label fw-semibold">Skema Sertifikasi <span class="text-danger">*</span></label>
                        <select class="form-select @error('scheme_id') is-invalid @enderror" id="scheme_id" name="scheme_id" required>
                            <option value="">Pilih skema</option>
                            @foreach ($schemes as $scheme)
                                <option value="{{ $scheme->id }}" @selected((string) $selectedScheme === (string) $scheme->id)>
                                    {{ $scheme->code }} - {{ $scheme->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('scheme_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="scheme_version_id" class="form-label fw-semibold">Versi Skema</label>
                        <select class="form-select @error('scheme_version_id') is-invalid @enderror" id="scheme_version_id" name="scheme_version_id">
                            <option value="">Versi saat ini</option>
                            @foreach ($schemeVersions as $version)
                                <option value="{{ $version->id }}" data-scheme="{{ $version->scheme_id }}" @selected((string) $selectedVersion === (string) $version->id)>
                                    {{ $version->version }}{{ $version->is_current ? ' (aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('scheme_version_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="mitra_id" class="form-label fw-semibold">Mitra <span class="text-danger">*</span></label>
                        <select class="form-select @error('mitra_id') is-invalid @enderror" id="mitra_id" name="mitra_id" required>
                            <option value="">Pilih Mitra</option>
                            @foreach ($mitras as $mitra)
                                <option value="{{ $mitra->id }}" @selected((string) $selectedMitra === (string) $mitra->id)>
                                    {{ $mitra->code }} - {{ $mitra->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('mitra_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="tuk_id" class="form-label fw-semibold">TUK Pelaksanaan <span class="text-danger">*</span></label>
                        <select class="form-select @error('tuk_id') is-invalid @enderror" id="tuk_id" name="tuk_id" required>
                            <option value="">Pilih Mitra terlebih dahulu</option>
                            @foreach ($tuks as $tuk)
                                <option value="{{ $tuk->id }}" data-mitra="{{ $tuk->mitra_id }}" @selected((string) $selectedTuk === (string) $tuk->id)>
                                    {{ $tuk->code }} - {{ $tuk->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('tuk_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">TUK hanya menampilkan unit milik Mitra yang dipilih.</div>
                    </div>

                    <div class="col-md-4">
                        <label for="assessment_date" class="form-label fw-semibold">Tanggal Asesmen <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('assessment_date') is-invalid @enderror" id="assessment_date" name="assessment_date"
                               value="{{ old('assessment_date', $schedule->assessment_date?->toDateString()) }}" min="{{ now()->toDateString() }}" required>
                        @error('assessment_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label for="start_time" class="form-label fw-semibold">Waktu Mulai <span class="text-danger">*</span></label>
                        <input type="time" class="form-control @error('start_time') is-invalid @enderror" id="start_time" name="start_time"
                               value="{{ old('start_time', $schedule->start_time ? substr((string) $schedule->start_time, 0, 5) : '08:00') }}" required>
                        @error('start_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label for="end_time" class="form-label fw-semibold">Waktu Selesai <span class="text-danger">*</span></label>
                        <input type="time" class="form-control @error('end_time') is-invalid @enderror" id="end_time" name="end_time"
                               value="{{ old('end_time', $schedule->end_time ? substr((string) $schedule->end_time, 0, 5) : '12:00') }}" required>
                        @error('end_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label for="registration_deadline" class="form-label fw-semibold">Batas Pendaftaran</label>
                        <input type="date" class="form-control @error('registration_deadline') is-invalid @enderror" id="registration_deadline" name="registration_deadline"
                               value="{{ old('registration_deadline', $schedule->registration_deadline?->toDateString()) }}">
                        @error('registration_deadline')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="participant_capacity" class="form-label fw-semibold">Kapasitas Peserta <span class="text-danger">*</span></label>
                        <input type="number" class="form-control @error('participant_capacity') is-invalid @enderror" id="participant_capacity" name="participant_capacity"
                               value="{{ old('participant_capacity', $schedule->participant_capacity ?: 10) }}" min="1" max="500" required>
                        @error('participant_capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Tidak boleh lebih kecil dari jumlah peserta aktif saat ini.</div>
                    </div>

                    <div class="col-md-6">
                        <label for="location_name" class="form-label fw-semibold">Lokasi</label>
                        <input type="text" class="form-control @error('location_name') is-invalid @enderror" id="location_name" name="location_name"
                               value="{{ old('location_name', $schedule->location_name ?? $schedule->location) }}" placeholder="Nama gedung / alamat singkat">
                        @error('location_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="room_name" class="form-label fw-semibold">Ruang</label>
                        <input type="text" class="form-control @error('room_name') is-invalid @enderror" id="room_name" name="room_name"
                               value="{{ old('room_name', $schedule->room_name) }}" placeholder="Ruang asesmen">
                        @error('room_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label for="notes" class="form-label fw-semibold">Catatan</label>
                        <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $schedule->notes) }}</textarea>
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card sim-card sticky-lg-top" style="top: 1rem;">
            <div class="card-header">Pratinjau Jadwal</div>
            <div class="card-body small">
                <div class="mb-2"><span class="text-muted">Judul:</span> <span id="preview-title" class="fw-semibold">-</span></div>
                <div class="mb-2"><span class="text-muted">Skema:</span> <span id="preview-scheme">-</span></div>
                <div class="mb-2"><span class="text-muted">Mitra:</span> <span id="preview-mitra">-</span></div>
                <div class="mb-2"><span class="text-muted">TUK:</span> <span id="preview-tuk">-</span></div>
                <div class="mb-2"><span class="text-muted">Tanggal:</span> <span id="preview-date">-</span></div>
                <div class="mb-2"><span class="text-muted">Waktu:</span> <span id="preview-time">-</span></div>
                <div class="mb-2"><span class="text-muted">Kapasitas:</span> <span id="preview-capacity">-</span> peserta</div>
                <div class="mb-2"><span class="text-muted">Lokasi:</span> <span id="preview-location">-</span></div>
                <hr>
                <p class="text-muted mb-0">
                    Jadwal disimpan sebagai <strong>draf</strong>. Buka pendaftaran peserta dari halaman detail setelah jadwal ditinjau.
                </p>
            </div>
            <div class="card-footer d-grid gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan sebagai Draf
                </button>
                <a href="{{ $schedule->exists ? route('assessment-schedules.show', $schedule) : route('assessment-schedules.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const mitra = document.getElementById('mitra_id');
            const tuk = document.getElementById('tuk_id');
            const scheme = document.getElementById('scheme_id');
            const version = document.getElementById('scheme_version_id');
            const fields = {
                title: document.getElementById('title'),
                date: document.getElementById('assessment_date'),
                start: document.getElementById('start_time'),
                end: document.getElementById('end_time'),
                capacity: document.getElementById('participant_capacity'),
                location: document.getElementById('location_name'),
            };

            const filterTuks = () => {
                const selected = mitra.value;
                let firstVisible = null;

                Array.from(tuk.options).forEach((option, index) => {
                    if (index === 0) return;
                    const belongs = !selected || option.dataset.mitra === selected;
                    option.hidden = !belongs;
                    option.disabled = !belongs;
                    if (belongs && firstVisible === null) firstVisible = option;
                });

                if (tuk.selectedOptions[0]?.disabled) {
                    tuk.value = firstVisible ? firstVisible.value : '';
                }
            };

            const filterVersions = () => {
                const selected = scheme.value;
                let firstVisible = null;

                Array.from(version.options).forEach((option, index) => {
                    if (index === 0) return;
                    const belongs = !selected || option.dataset.scheme === selected;
                    option.hidden = !belongs;
                    option.disabled = !belongs;
                    if (belongs && firstVisible === null) firstVisible = option;
                });

                if (version.selectedOptions[0]?.disabled) {
                    version.value = firstVisible ? firstVisible.value : '';
                }
            };

            const text = (select) => select.selectedOptions[0]?.textContent?.trim() || '-';

            const updatePreview = () => {
                document.getElementById('preview-title').textContent = fields.title.value || '-';
                document.getElementById('preview-scheme').textContent = text(scheme);
                document.getElementById('preview-mitra').textContent = text(mitra);
                document.getElementById('preview-tuk').textContent = text(tuk);
                document.getElementById('preview-date').textContent = fields.date.value || '-';
                document.getElementById('preview-time').textContent = `${fields.start.value || '-'} - ${fields.end.value || '-'}`;
                document.getElementById('preview-capacity').textContent = fields.capacity.value || '-';
                document.getElementById('preview-location').textContent = fields.location.value || '-';
            };

            mitra.addEventListener('change', () => { filterTuks(); updatePreview(); });
            scheme.addEventListener('change', () => { filterVersions(); updatePreview(); });
            Object.values(fields).forEach((field) => field?.addEventListener('input', updatePreview));
            tuk.addEventListener('change', updatePreview);

            filterTuks();
            filterVersions();
            updatePreview();
        });
    </script>
@endpush
