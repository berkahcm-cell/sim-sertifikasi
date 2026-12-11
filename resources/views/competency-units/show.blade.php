@extends('layouts.app')

@section('title', 'Detail Unit Kompetensi')

@section('page-header')
    <x-page-header :title="$unit->title" :subtitle="'Kode '.$unit->code.' - '.($unit->scheme?->name ?? 'Tanpa skema')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Unit Kompetensi', 'url' => route('competency-units.index')],
                ['label' => $unit->code],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($canEdit)
                <a href="{{ route('competency-units.edit', $unit) }}" class="btn btn-primary">
                    <i class="bi bi-pencil me-1"></i> Edit Unit
                </a>
            @endif
            <a href="{{ route('competency-units.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php
        $criteriaCount = $unit->elements->sum(fn ($element) => $element->performanceCriteria->count());
    @endphp

    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1">Periksa kembali data yang dikirim:</div>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Status Unit</div>
                <div class="fs-5 fw-semibold mt-1"><x-competency-unit-status :status="$unit->status" /></div>
                <div class="small text-muted mt-2">Urutan ke-{{ $unit->sort_order }} dalam skema.</div>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Skema Induk</div>
                <div class="fw-semibold mt-1">{{ $unit->scheme?->name ?? '-' }}</div>
                <div class="small text-muted font-monospace">{{ $unit->scheme?->code ?? '-' }}</div>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Elemen Kompetensi</div>
                <div class="fs-4 fw-bold mt-1">{{ $unit->elements->count() }}</div>
                <div class="small text-muted mt-2">Struktur bertingkat unit &rarr; elemen &rarr; KUK.</div>
            </div></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Kriteria Unjuk Kerja</div>
                <div class="fs-4 fw-bold mt-1">{{ $criteriaCount }}</div>
                <div class="small text-muted mt-2">Total KUK pada seluruh elemen.</div>
            </div></div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-8">
            <div class="card sim-card h-100"><div class="card-body">
                <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Identitas Unit</h2>
                <dl class="row mb-0 small">
                    <dt class="col-sm-4">Kode Unit</dt><dd class="col-sm-8 font-monospace">{{ $unit->code }}</dd>
                    <dt class="col-sm-4">Judul Unit</dt><dd class="col-sm-8">{{ $unit->title }}</dd>
                    <dt class="col-sm-4">Standar Kompetensi</dt><dd class="col-sm-8">{{ $unit->standard_reference ?: '-' }}</dd>
                    <dt class="col-sm-4">Versi Standar</dt><dd class="col-sm-8">{{ $unit->standard_version ?: '-' }}</dd>
                    <dt class="col-sm-4">Dibuat</dt><dd class="col-sm-8">{{ $unit->created_at?->format('d-m-Y H:i') }} oleh {{ $unit->creator?->name ?? 'Sistem' }}</dd>
                    <dt class="col-sm-4">Diperbarui</dt><dd class="col-sm-8">{{ $unit->updated_at?->format('d-m-Y H:i') }} oleh {{ $unit->updater?->name ?? 'Sistem' }}</dd>
                </dl>
                <div class="mt-3 small">
                    <div class="fw-semibold">Deskripsi</div>
                    <p class="text-muted mb-2">{{ $unit->description ?: '-' }}</p>
                    <div class="fw-semibold">Referensi Asesmen</div>
                    <p class="text-muted mb-0">{{ $unit->assessment_reference ?: 'Belum diisi.' }}</p>
                </div>
            </div></div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card sim-card h-100"><div class="card-body">
                <h2 class="h6 text-uppercase text-muted border-bottom pb-2">Status dan Arsip</h2>
                @if ($canEdit)
                    <form method="POST" action="{{ route('competency-units.status', $unit) }}" class="mb-3">
                        @csrf
                        @method('PATCH')
                        <label for="unit_status" class="form-label small fw-semibold">Ubah Status</label>
                        <div class="input-group input-group-sm">
                            <select class="form-select" id="unit_status" name="status">
                                @foreach ($statuses as $key => $label)
                                    <option value="{{ $key }}" @selected($unit->status?->value === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-primary"
                                    onclick="return confirm('Ubah status unit kompetensi ini?');">Simpan</button>
                        </div>
                    </form>
                @endif
                @if ($canDelete)
                    <form method="POST" action="{{ route('competency-units.destroy', $unit) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100"
                                onclick="return confirm('Arsipkan unit ini? Unit hanya dapat diarsipkan bila belum dipakai dalam asesmen dan tidak memiliki instrumen.');">
                            <i class="bi bi-archive me-1"></i> Arsipkan Unit
                        </button>
                    </form>
                @else
                    <p class="small text-muted mb-0">
                        Pengarsipan tidak tersedia. Unit dengan riwayat asesmen/APL-02 atau instrumen harus dinonaktifkan, bukan dihapus,
                        agar referensi historis tetap utuh.
                    </p>
                @endif
            </div></div>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Struktur Elemen dan KUK</span>
            <span class="badge text-bg-light fw-normal">{{ $unit->elements->count() }} elemen</span>
        </div>
        <div class="card-body">
            @if ($unit->elements->isEmpty())
                <p class="text-muted text-center py-4 mb-0">Belum ada elemen. Tambahkan elemen pertama di bawah.</p>
            @else
                <div class="accordion" id="elementAccordion">
                    @foreach ($unit->elements as $element)
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="heading-{{ $element->id }}">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                        data-bs-target="#element-{{ $element->id }}" aria-expanded="false"
                                        aria-controls="element-{{ $element->id }}">
                                    <span class="me-2 font-monospace small text-muted">{{ $element->code ?: 'Elemen '.$element->sort_order }}</span>
                                    <span class="fw-semibold">{{ $element->title }}</span>
                                    <span class="badge text-bg-secondary ms-2">{{ $element->performanceCriteria->count() }} KUK</span>
                                </button>
                            </h2>
                            <div id="element-{{ $element->id }}" class="accordion-collapse collapse"
                                 aria-labelledby="heading-{{ $element->id }}" data-bs-parent="#elementAccordion">
                                <div class="accordion-body">
                                    @if ($element->description)
                                        <p class="small text-muted">{{ $element->description }}</p>
                                    @endif

                                    <div class="table-responsive mb-3">
                                        <table class="table table-sm align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th style="width: 8%">Urutan</th>
                                                    <th style="width: 15%">Kode/Nomor</th>
                                                    <th>Kriteria Unjuk Kerja</th>
                                                    <th class="text-end" style="width: 20%">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse ($element->performanceCriteria as $criterion)
                                                    <tr>
                                                        <td class="small text-center">{{ $criterion->sort_order }}</td>
                                                        <td class="small font-monospace">{{ $criterion->code ?: '-' }}</td>
                                                        <td class="small">{{ $criterion->description }}</td>
                                                        <td class="text-end">
                                                            @if ($canManageCriteria)
                                                                <div class="d-flex justify-content-end gap-1">
                                                                    <button type="button" class="btn btn-sm btn-outline-secondary"
                                                                            data-bs-toggle="collapse" data-bs-target="#kuk-edit-{{ $criterion->id }}"
                                                                            title="Edit KUK"><i class="bi bi-pencil"></i></button>
                                                                    <form method="POST"
                                                                          action="{{ route('competency-units.elements.criteria.destroy', [$unit, $element, $criterion]) }}">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Arsipkan KUK"
                                                                                onclick="return confirm('Arsipkan KUK ini? Pastikan belum dipakai dalam asesmen atau APL-02.');">
                                                                            <i class="bi bi-archive"></i>
                                                                        </button>
                                                                    </form>
                                                                </div>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    @if ($canManageCriteria)
                                                        <tr class="collapse" id="kuk-edit-{{ $criterion->id }}">
                                                            <td colspan="4" class="bg-light">
                                                                <form method="POST"
                                                                      action="{{ route('competency-units.elements.criteria.update', [$unit, $element, $criterion]) }}"
                                                                      class="row g-2 align-items-end">
                                                                    @csrf
                                                                    @method('PUT')
                                                                    <div class="col-md-2">
                                                                        <label class="form-label small mb-1">Kode/Nomor</label>
                                                                        <input type="text" class="form-control form-control-sm" name="code"
                                                                               value="{{ $criterion->code }}" maxlength="50">
                                                                    </div>
                                                                    <div class="col-md-2">
                                                                        <label class="form-label small mb-1">Urutan</label>
                                                                        <input type="number" class="form-control form-control-sm" name="sort_order"
                                                                               value="{{ $criterion->sort_order }}" min="0" max="9999">
                                                                    </div>
                                                                    <div class="col-md-5">
                                                                        <label class="form-label small mb-1">Deskripsi KUK</label>
                                                                        <input type="text" class="form-control form-control-sm" name="description"
                                                                               value="{{ $criterion->description }}" required maxlength="5000">
                                                                    </div>
                                                                    <div class="col-md-3">
                                                                        <button type="submit" class="btn btn-sm btn-primary w-100">Simpan Perubahan</button>
                                                                    </div>
                                                                </form>
                                                            </td>
                                                        </tr>
                                                    @endif
                                                @empty
                                                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada KUK pada elemen ini.</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>

                                    @if ($canManageCriteria)
                                        <form method="POST"
                                              action="{{ route('competency-units.elements.criteria.store', [$unit, $element]) }}"
                                              class="row g-2 align-items-end border-top pt-3">
                                            @csrf
                                            <div class="col-md-2">
                                                <label class="form-label small mb-1">Kode/Nomor</label>
                                                <input type="text" class="form-control form-control-sm" name="code" maxlength="50"
                                                       placeholder="1.1">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label small mb-1">Urutan</label>
                                                <input type="number" class="form-control form-control-sm" name="sort_order" min="0" max="9999"
                                                       placeholder="Otomatis">
                                            </div>
                                            <div class="col-md-5">
                                                <label class="form-label small mb-1">Deskripsi KUK <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control form-control-sm" name="description" required maxlength="5000">
                                            </div>
                                            <div class="col-md-3">
                                                <button type="submit" class="btn btn-sm btn-success w-100">
                                                    <i class="bi bi-plus-lg me-1"></i> Tambah KUK
                                                </button>
                                            </div>
                                        </form>
                                    @endif

                                    @if ($canManageElements)
                                        <div class="mt-3 border-top pt-3">
                                            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse"
                                                    data-bs-target="#element-edit-{{ $element->id }}">
                                                <i class="bi bi-pencil me-1"></i> Edit Elemen
                                            </button>
                                            <form method="POST" action="{{ route('competency-units.elements.destroy', [$unit, $element]) }}"
                                                  class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Arsipkan elemen ini beserta KUK-nya? Pastikan belum dipakai dalam asesmen.');">
                                                    <i class="bi bi-archive me-1"></i> Arsipkan Elemen
                                                </button>
                                            </form>

                                            <div class="collapse mt-2" id="element-edit-{{ $element->id }}">
                                                <form method="POST" action="{{ route('competency-units.elements.update', [$unit, $element]) }}"
                                                      class="row g-2 align-items-end">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="col-md-2">
                                                        <label class="form-label small mb-1">Kode/Nomor</label>
                                                        <input type="text" class="form-control form-control-sm" name="code"
                                                               value="{{ $element->code }}" maxlength="50">
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label small mb-1">Urutan</label>
                                                        <input type="number" class="form-control form-control-sm" name="sort_order"
                                                               value="{{ $element->sort_order }}" min="0" max="9999">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label small mb-1">Judul Elemen <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control form-control-sm" name="title"
                                                               value="{{ $element->title }}" required maxlength="255">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label small mb-1">Deskripsi</label>
                                                        <input type="text" class="form-control form-control-sm" name="description"
                                                               value="{{ $element->description }}" maxlength="5000">
                                                    </div>
                                                    <div class="col-12">
                                                        <button type="submit" class="btn btn-sm btn-primary">Simpan Elemen</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if ($canManageElements)
        <div class="card sim-card mb-3">
            <div class="card-header">Tambah Elemen Kompetensi</div>
            <div class="card-body">
                <form method="POST" action="{{ route('competency-units.elements.store', $unit) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Kode/Nomor</label>
                        <input type="text" class="form-control form-control-sm" name="code" maxlength="50" placeholder="1">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" class="form-control form-control-sm" name="sort_order" min="0" max="9999" placeholder="Otomatis">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Judul Elemen <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-sm" name="title" required maxlength="255">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Deskripsi</label>
                        <input type="text" class="form-control form-control-sm" name="description" maxlength="5000">
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Elemen
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card sim-card">
        <div class="card-header">Riwayat Aktivitas Unit</div>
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
@endsection
