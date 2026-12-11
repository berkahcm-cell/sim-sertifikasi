@extends('layouts.app')

@section('title', 'Detail Skema Sertifikasi')

@section('page-header')
    <x-page-header :title="$scheme->name" :subtitle="'Kode '.$scheme->code.' - Versi '.$scheme->version">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Skema Sertifikasi', 'url' => route('schemes.index')],
                ['label' => $scheme->name],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('update', $scheme)
                <a href="{{ route('schemes.edit', $scheme) }}" class="btn btn-primary">
                    <i class="bi bi-pencil me-1"></i> Edit Skema
                </a>
            @endcan
            <a href="{{ route('schemes.documents.index', $scheme) }}" class="btn btn-outline-secondary">
                <i class="bi bi-folder2-open me-1"></i> Dokumen
            </a>
            <a href="{{ route('schemes.activity', $scheme) }}" class="btn btn-outline-secondary">
                <i class="bi bi-clock-history me-1"></i> Riwayat
            </a>
            <a href="{{ route('schemes.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $user = auth()->user();
        $transitions = collect($allowedTransitions)
            ->filter(fn ($target) => $user->can('transition', [$scheme, $target]))
            ->values();
        $typeLabel = $scheme->type ? (config('sim_serti.scheme_types.'.$scheme->type) ?? $scheme->type) : '-';
        $versionValue = fn (string $field) => old($field, $currentVersion?->{$field} ?? $scheme->{$field});
        $versionDate = function (string $field) use ($currentVersion, $scheme) {
            $current = old($field, $currentVersion?->{$field} ?? $scheme->{$field});

            return $current instanceof \DateTimeInterface ? $current->format('Y-m-d') : $current;
        };
    @endphp

    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Status Skema</div>
                    <div class="fs-5 fw-semibold mt-1"><x-scheme-status :status="$scheme->status" /></div>
                    <div class="small text-muted mt-2">Hanya berubah melalui transisi resmi yang diaudit.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Versi Saat Ini</div>
                    <div class="fs-5 fw-bold mt-1 font-monospace">{{ $scheme->version }}</div>
                    <div class="small text-muted mt-2">{{ $versions->count() }} versi tercatat.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Dokumen Privat</div>
                    <div class="fs-4 fw-bold mt-1">{{ $documents->count() }}</div>
                    <div class="small text-muted mt-2">Tidak memakai URL publik permanen.</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small">Asesor Terotorisasi</div>
                    <div class="fs-4 fw-bold mt-1">{{ $assessorAuthorizations->count() }}</div>
                    <div class="small text-muted mt-2">Relasi dari modul asesor Sprint 08.</div>
                </div>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-profil" type="button" role="tab">Identitas</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-status" type="button" role="tab">Status</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-versi" type="button" role="tab">Versi</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-dokumen" type="button" role="tab">Dokumen</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-asesor" type="button" role="tab">Asesor</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-unit" type="button" role="tab">Unit Kompetensi</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-riwayat" type="button" role="tab">Riwayat</button>
        </li>
    </ul>

    <div class="tab-content card sim-card border-top-0 rounded-top-0">
        <div class="tab-pane fade show active p-3" id="tab-profil" role="tabpanel">
            <div class="row g-4">
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Identitas Skema</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Kode Skema</dt><dd class="col-sm-8 font-monospace">{{ $scheme->code }}</dd>
                        <dt class="col-sm-4">Nama Skema</dt><dd class="col-sm-8">{{ $scheme->name }}</dd>
                        <dt class="col-sm-4">Jenis</dt><dd class="col-sm-8">{{ $typeLabel }}</dd>
                        <dt class="col-sm-4">Versi</dt><dd class="col-sm-8 font-monospace">{{ $scheme->version }}</dd>
                        <dt class="col-sm-4">Nomor Dokumen</dt><dd class="col-sm-8">{{ $scheme->document_number ?: '-' }}</dd>
                        <dt class="col-sm-4">Dibuat</dt><dd class="col-sm-8">{{ $scheme->created_at?->format('d-m-Y H:i') }}</dd>
                        <dt class="col-sm-4">Diperbarui</dt><dd class="col-sm-8">{{ $scheme->updated_at?->format('d-m-Y H:i') }}</dd>
                    </dl>
                </div>
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Masa Berlaku</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Mulai Berlaku</dt><dd class="col-sm-8">{{ $scheme->effective_from?->format('d-m-Y') ?? '-' }}</dd>
                        <dt class="col-sm-4">Akhir Berlaku</dt><dd class="col-sm-8">{{ $scheme->effective_until?->format('d-m-Y') ?? '-' }}</dd>
                        <dt class="col-sm-4">Peninjauan</dt><dd class="col-sm-8">{{ $scheme->review_date?->format('d-m-Y') ?? '-' }}</dd>
                        <dt class="col-sm-4">Dipublikasikan</dt><dd class="col-sm-8">{{ $scheme->published_at?->format('d-m-Y H:i') ?? 'Belum dipublikasikan' }}</dd>
                    </dl>
                </div>
                <div class="col-12">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Deskripsi dan Persyaratan</h2>
                    <div class="small">
                        <div class="fw-semibold">Deskripsi / Tujuan</div>
                        <p class="text-muted">{{ $scheme->description ?: '-' }}</p>
                        <div class="fw-semibold">Persyaratan</div>
                        <p class="text-muted mb-0">{{ $scheme->requirements ?: '-' }}</p>
                    </div>
                </div>
                @can('view', $scheme)
                    @if ($scheme->notes)
                        <div class="col-12">
                            <div class="alert alert-light border small mb-0">
                                <span class="fw-semibold">Catatan internal:</span> {{ $scheme->notes }}
                            </div>
                        </div>
                    @endif
                @endcan
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-status" role="tabpanel">
            <div class="row g-4">
                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Verifikasi</h2>
                    <dl class="row mb-0 small">
                        <dt class="col-sm-5">Status Saat Ini</dt><dd class="col-sm-7"><x-scheme-status :status="$scheme->status" /></dd>
                        <dt class="col-sm-5">Diajukan</dt><dd class="col-sm-7">{{ $scheme->submitted_at?->format('d-m-Y H:i') ?? '-' }}</dd>
                        <dt class="col-sm-5">Diverifikasi</dt><dd class="col-sm-7">{{ $scheme->verified_at?->format('d-m-Y H:i') ?? '-' }}</dd>
                        <dt class="col-sm-5">Diverifikasi Oleh</dt><dd class="col-sm-7">{{ $scheme->verifier?->name ?? '-' }}</dd>
                    </dl>
                    <p class="small text-muted mt-3 mb-0">
                        Status aktif tidak otomatis berarti skema telah memenuhi seluruh persyaratan regulasi. Pastikan
                        dokumen resmi dan SOP LSP sudah sesuai.
                    </p>
                </div>

                <div class="col-12 col-lg-6">
                    <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Ubah Status</h2>
                    @if ($transitions->isNotEmpty())
                        <form method="POST" action="{{ route('schemes.status', $scheme) }}">
                            @csrf
                            @method('PATCH')
                            <div class="mb-2">
                                <label for="status_transition" class="form-label fw-semibold small">Status Tujuan</label>
                                <select class="form-select" id="status_transition" name="status" required>
                                    @foreach ($transitions as $target)
                                        <option value="{{ $target->value }}">{{ $target->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-2">
                                <label for="status_reason" class="form-label fw-semibold small">Alasan</label>
                                <textarea class="form-control" id="status_reason" name="reason" rows="2" maxlength="1000"
                                          placeholder="Wajib untuk perlu perbaikan, ditangguhkan, nonaktif, atau kedaluwarsa."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"
                                    onclick="return confirm('Ubah status skema ini? Riwayat operasional tetap tersimpan.');">
                                <i class="bi bi-arrow-repeat me-1"></i> Simpan Status
                            </button>
                        </form>
                    @else
                        <p class="small text-muted mt-3 mb-0">Tidak ada transisi status yang tersedia untuk akun Anda.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-versi" role="tabpanel">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Versi</th>
                            <th>Nama</th>
                            <th>Berlaku</th>
                            <th>Alasan Perubahan</th>
                            <th>Dibuat Oleh</th>
                            <th>Status</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($versions as $version)
                            <tr>
                                <td class="small font-monospace fw-semibold">{{ $version->version }}</td>
                                <td class="small">{{ $version->name }}</td>
                                <td class="small text-nowrap">
                                    {{ $version->effective_from?->format('d-m-Y') ?? '-' }} s.d.
                                    {{ $version->effective_until?->format('d-m-Y') ?? '-' }}
                                </td>
                                <td class="small">{{ $version->change_reason ?: '-' }}</td>
                                <td class="small">{{ $version->creator?->name ?? 'Sistem' }}</td>
                                <td class="small">
                                    @if ($version->is_current)
                                        <span class="badge text-bg-success">Versi Aktif</span>
                                    @else
                                        <span class="badge text-bg-secondary">Digantikan</span>
                                    @endif
                                </td>
                                <td class="small text-muted text-nowrap">
                                    {{ $version->created_at?->format('d-m-Y H:i') }}
                                    @if ($version->superseded_at)
                                        <div>Digantikan {{ $version->superseded_at->format('d-m-Y H:i') }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Riwayat versi belum tersedia.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @can('manageVersions', $scheme)
                <hr>
                <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Buat Versi Baru</h2>
                <p class="small text-muted">
                    Versi lama tidak ditimpa. Versi baru akan berstatus draft/menunggu verifikasi dan tidak aktif otomatis.
                </p>
                <form method="POST" action="{{ route('schemes.versions.store', $scheme) }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="new_version" class="form-label fw-semibold small">Versi Baru <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm font-monospace @error('version') is-invalid @enderror"
                                   id="new_version" name="version" value="{{ old('version') }}" required maxlength="20" placeholder="1.1">
                            @error('version')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-5">
                            <label for="new_name" class="form-label fw-semibold small">Nama Skema <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm @error('name') is-invalid @enderror"
                                   id="new_name" name="name" value="{{ $versionValue('name') }}" required maxlength="255">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="new_type" class="form-label fw-semibold small">Jenis</label>
                            <select class="form-select form-select-sm @error('type') is-invalid @enderror" id="new_type" name="type">
                                <option value="">Pilih jenis</option>
                                @foreach (config('sim_serti.scheme_types', []) as $key => $label)
                                    <option value="{{ $key }}" @selected((string) $versionValue('type') === (string) $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="new_document_number" class="form-label fw-semibold small">Nomor Dokumen / Penetapan</label>
                            <input type="text" class="form-control form-control-sm @error('document_number') is-invalid @enderror"
                                   id="new_document_number" name="document_number" value="{{ $versionValue('document_number') }}" maxlength="100">
                            @error('document_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="new_effective_from" class="form-label fw-semibold small">Mulai Berlaku</label>
                            <input type="date" class="form-control form-control-sm" id="new_effective_from" name="effective_from"
                                   value="{{ $versionDate('effective_from') }}">
                        </div>
                        <div class="col-md-4">
                            <label for="new_effective_until" class="form-label fw-semibold small">Akhir Berlaku</label>
                            <input type="date" class="form-control form-control-sm @error('effective_until') is-invalid @enderror"
                                   id="new_effective_until" name="effective_until" value="{{ $versionDate('effective_until') }}">
                            @error('effective_until')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="new_review_date" class="form-label fw-semibold small">Tanggal Peninjauan</label>
                            <input type="date" class="form-control form-control-sm" id="new_review_date" name="review_date"
                                   value="{{ $versionDate('review_date') }}">
                        </div>
                        <div class="col-md-8">
                            <label for="new_description" class="form-label fw-semibold small">Deskripsi / Tujuan</label>
                            <textarea class="form-control form-control-sm" id="new_description" name="description" rows="2" maxlength="5000">{{ $versionValue('description') }}</textarea>
                        </div>
                        <div class="col-md-4">
                            <label for="new_requirements" class="form-label fw-semibold small">Persyaratan</label>
                            <textarea class="form-control form-control-sm" id="new_requirements" name="requirements" rows="2" maxlength="5000">{{ $versionValue('requirements') }}</textarea>
                        </div>
                        <div class="col-12">
                            <label for="new_reason" class="form-label fw-semibold small">Alasan Perubahan Versi <span class="text-danger">*</span></label>
                            <textarea class="form-control form-control-sm @error('reason') is-invalid @enderror" id="new_reason"
                                      name="reason" rows="2" required maxlength="1000">{{ old('reason') }}</textarea>
                            @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-sm btn-primary"
                                    onclick="return confirm('Buat versi baru? Riwayat versi lama tetap tersimpan dan status perlu diverifikasi ulang.');">
                                <i class="bi bi-layers me-1"></i> Buat Versi Baru
                            </button>
                        </div>
                    </div>
                </form>
            @endcan
        </div>

        <div class="tab-pane fade p-3" id="tab-dokumen" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted">{{ $documents->count() }} dokumen tersimpan pada penyimpanan privat.</span>
                <a href="{{ route('schemes.documents.index', $scheme) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-folder2-open me-1"></i> Kelola Dokumen
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Jenis</th><th>Nama File</th><th>Diunggah</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($documents->take(5) as $document)
                            <tr>
                                <td class="small">{{ \App\Enums\SchemeDocumentType::labelFor($document->category) }}</td>
                                <td class="small">{{ $document->original_name }}</td>
                                <td class="small text-muted">{{ $document->created_at?->format('d-m-Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('schemes.documents.download', [$scheme, $document->id]) }}"
                                       class="btn btn-sm btn-outline-secondary" title="Unduh">
                                        <i class="bi bi-download"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Dokumen belum tersedia.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-asesor" role="tabpanel">
            <p class="small text-muted">Relasi ini berasal dari modul asesor (Sprint 08) dan tidak diduplikasi pada modul skema.</p>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Asesor</th><th>Nomor Registrasi</th><th>Ditetapkan</th><th>Berakhir</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($assessorAuthorizations as $authorization)
                            <tr>
                                <td class="small fw-semibold">{{ $authorization->assessor?->name ?? '-' }}</td>
                                <td class="small font-monospace">{{ $authorization->assessor?->registration_number ?? '-' }}</td>
                                <td class="small text-nowrap">{{ $authorization->assigned_at?->format('d-m-Y') ?? '-' }}</td>
                                <td class="small text-nowrap">{{ $authorization->expires_at?->format('d-m-Y') ?? '-' }}</td>
                                <td class="small">
                                    <span class="badge text-bg-{{ $authorization->is_active ? 'success' : 'secondary' }}">
                                        {{ $authorization->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada asesor yang diotorisasi untuk skema ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-unit" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted">{{ $competencyUnits->count() }} unit kompetensi terhubung ke skema ini.</span>
                <div class="d-flex gap-2">
                    @can('viewAny', \App\Modules\SchemeManagement\Models\CompetencyUnit::class)
                        <a href="{{ route('competency-units.index', ['scheme_id' => $scheme->id]) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-list-ul me-1"></i> Lihat Semua Unit
                        </a>
                    @endcan
                    @can('create', \App\Modules\SchemeManagement\Models\CompetencyUnit::class)
                        <a href="{{ route('competency-units.create') }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Unit
                        </a>
                    @endcan
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Urutan</th><th>Kode</th><th>Judul Unit</th><th>Standar</th><th class="text-center">Elemen</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($competencyUnits as $unit)
                            <tr>
                                <td class="small text-center">{{ $unit->sort_order }}</td>
                                <td class="small font-monospace">{{ $unit->code }}</td>
                                <td class="small fw-semibold">{{ $unit->title }}</td>
                                <td class="small">{{ $unit->standard_reference ?: '-' }}</td>
                                <td class="small text-center">{{ $unit->elements_count }}</td>
                                <td class="small"><x-competency-unit-status :status="$unit->status" /></td>
                                <td class="text-end">
                                    @can('view', $unit)
                                        <a href="{{ route('competency-units.show', $unit) }}" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada unit kompetensi pada skema ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade p-3" id="tab-riwayat" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="small text-muted">Maksimal 10 aktivitas terbaru.</span>
                <a href="{{ route('schemes.activity', $scheme) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-clock-history me-1"></i> Lihat Semua
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Waktu</th><th>Aksi</th><th>Aktor</th><th>Ringkasan</th></tr></thead>
                    <tbody>
                        @forelse ($activities as $activity)
                            <tr>
                                <td class="small text-muted text-nowrap">{{ $activity->created_at?->format('d-m-Y H:i') }}</td>
                                <td class="small font-monospace">{{ $activity->action }}</td>
                                <td class="small">{{ $activity->actor_name ?: 'Sistem' }}</td>
                                <td class="small">{{ $activity->summary }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Riwayat perubahan belum tersedia.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
