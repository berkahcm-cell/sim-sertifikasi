@php
    $selectedScheme = (string) old('scheme_id', $registration?->scheme_id ?? '');
    $selectedMitra = (string) old('mitra_id', $registration?->mitra_id ?? '');
    $selectedTuk = (string) old('tuk_id', $registration?->tuk_id ?? '');
    $tukMap = $mitras->mapWithKeys(fn ($mitra) => [
        (string) $mitra->id => $mitra->tuk
            ? [['id' => $mitra->tuk->id, 'name' => $mitra->tuk->name, 'city' => $mitra->tuk->city]]
            : [],
    ]);
@endphp

@if ($missingFields !== [])
    <div class="alert alert-warning d-flex gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
        <div>
            <div class="fw-semibold">Profil belum lengkap.</div>
            <div class="small">Lengkapi {{ implode(', ', $missingFields) }} agar pendaftaran dapat dikirim.</div>
            <a href="{{ route('applicant.profile.edit') }}" class="small">Lengkapi profil sekarang</a>
        </div>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card sim-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>1. Pilih Skema Sertifikasi</span>
                <span class="badge text-bg-light fw-normal">{{ $schemes->count() }} skema tersedia</span>
            </div>
            <div class="card-body">
                @error('scheme_id')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
                @forelse ($schemes as $scheme)
                    <div class="border rounded-3 p-3 mb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="scheme_id" id="scheme-{{ $scheme->id }}"
                                   value="{{ $scheme->id }}" @checked($selectedScheme === (string) $scheme->id) required>
                            <label class="form-check-label w-100" for="scheme-{{ $scheme->id }}">
                                <span class="fw-semibold">{{ $scheme->name }}</span>
                                <span class="badge text-bg-light font-monospace ms-1">{{ $scheme->code }}</span>
                                <span class="badge text-bg-info ms-1">{{ $scheme->competency_units_count }} unit</span>
                                @if ($scheme->description)
                                    <span class="d-block small text-muted mt-1">{{ \Illuminate\Support\Str::limit($scheme->description, 180) }}</span>
                                @endif
                                @if ($scheme->requirements)
                                    <span class="d-block small text-muted mt-1"><strong>Persyaratan:</strong> {{ \Illuminate\Support\Str::limit($scheme->requirements, 220) }}</span>
                                @endif
                            </label>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-journal-x fs-2 d-block mb-2"></i>
                        Belum ada skema yang dipublikasikan untuk pendaftaran.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="card sim-card mt-3">
            <div class="card-header">2. Pilih Mitra dan TUK</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="mitra_id" class="form-label fw-semibold">Mitra <span class="text-danger">*</span></label>
                        <select class="form-select @error('mitra_id') is-invalid @enderror" id="mitra_id" name="mitra_id" required>
                            <option value="">Pilih Mitra</option>
                            @foreach ($mitras as $mitra)
                                <option value="{{ $mitra->id }}" @selected($selectedMitra === (string) $mitra->id)>
                                    {{ $mitra->name }} — {{ $mitra->city ?: $mitra->province ?: 'Lokasi tidak dicantumkan' }}
                                </option>
                            @endforeach
                        </select>
                        @error('mitra_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Hanya Mitra aktif dengan TUK aktif yang ditampilkan.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="tuk_id" class="form-label fw-semibold">TUK <span class="text-danger">*</span></label>
                        <select class="form-select @error('tuk_id') is-invalid @enderror" id="tuk_id" name="tuk_id" required>
                            <option value="">Pilih Mitra terlebih dahulu</option>
                            @foreach ($mitras as $mitra)
                                @if ($mitra->tuk)
                                    <option value="{{ $mitra->tuk->id }}" data-mitra="{{ $mitra->id }}" @selected($selectedTuk === (string) $mitra->tuk->id)>
                                        {{ $mitra->tuk->name }}{{ $mitra->tuk->city ? ' — '.$mitra->tuk->city : '' }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                        @error('tuk_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Satu Mitra hanya memiliki satu TUK sesuai konfigurasi LSP.</div>
                    </div>
                    <div class="col-12">
                        <label for="notes" class="form-label fw-semibold">Catatan Pendaftaran</label>
                        <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $registration->notes ?? '') }}</textarea>
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex flex-wrap justify-content-end gap-2">
                <a href="{{ route('registrations.my.index') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i> Simpan Draf
                </button>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card sim-card">
            <div class="card-header">Identitas Asesi</div>
            <div class="card-body small">
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Nama</span>
                    <span class="fw-semibold text-end">{{ $applicant?->name ?? '-' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">NIK</span>
                    <span class="font-monospace">{{ $applicant?->maskedNik() ?? '-' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Email</span>
                    <span class="text-end">{{ $applicant?->email ?? '-' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Telepon</span>
                    <span>{{ $applicant?->phone ?? '-' }}</span>
                </div>
                <hr>
                <div class="small text-muted">
                    Pendaftaran disimpan sebagai draf terlebih dahulu. Nomor pendaftaran dibuat otomatis saat Anda mengirim pendaftaran.
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        (function () {
            const tukMap = @json($tukMap);
            const mitra = document.getElementById('mitra_id');
            const tuk = document.getElementById('tuk_id');
            if (!mitra || !tuk) return;

            function refreshTuk(keepValue) {
                const options = tukMap[mitra.value] || [];
                const previous = keepValue ? tuk.value : '';
                tuk.innerHTML = '';

                if (!mitra.value) {
                    tuk.appendChild(new Option('Pilih Mitra terlebih dahulu', ''));
                    return;
                }

                if (options.length === 0) {
                    tuk.appendChild(new Option('Tidak ada TUK aktif untuk Mitra ini', ''));
                    return;
                }

                tuk.appendChild(new Option('Pilih TUK', ''));
                options.forEach(function (item) {
                    const label = item.city ? item.name + ' — ' + item.city : item.name;
                    const option = new Option(label, item.id);
                    if (String(item.id) === String(previous)) option.selected = true;
                    tuk.appendChild(option);
                });

                if (!keepValue && options.length === 1) {
                    tuk.value = String(options[0].id);
                }
            }

            mitra.addEventListener('change', function () { refreshTuk(false); });
            refreshTuk(true);
        })();
    </script>
@endpush
