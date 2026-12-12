@extends('layouts.app')

@section('title', 'Persyaratan APL-01')

@section('page-header')
    <x-page-header title="Persyaratan APL-01" subtitle="Atur dokumen administrasi per skema sertifikasi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pemeriksaan APL-01', 'url' => route('apl01.index')],
                ['label' => 'Persyaratan'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('apl01.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-header">Tambah Persyaratan</div>
        <div class="card-body">
            <form method="POST" action="{{ route('apl01.requirements.store') }}" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label for="scheme_id" class="form-label fw-semibold">Skema <span class="text-danger">*</span></label>
                    <select class="form-select @if ($errors->has('scheme_id')) is-invalid @endif" id="scheme_id" name="scheme_id" required>
                        <option value="">Pilih skema</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}" @selected((string) old('scheme_id', $filters['scheme_id'] ?? '') === (string) $scheme->id)>{{ $scheme->name }} ({{ $scheme->code }})</option>
                        @endforeach
                    </select>
                    @if ($errors->has('scheme_id'))<div class="invalid-feedback">{{ $errors->first('scheme_id') }}</div>@endif
                </div>
                <div class="col-md-3">
                    <label for="code" class="form-label fw-semibold">Kode <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @if ($errors->has('code')) is-invalid @endif" id="code" name="code" value="{{ old('code') }}" placeholder="ktp" maxlength="50" required>
                    @if ($errors->has('code'))<div class="invalid-feedback">{{ $errors->first('code') }}</div>@endif
                    <div class="form-text">Huruf kecil, angka, garis bawah, atau strip.</div>
                </div>
                <div class="col-md-5">
                    <label for="name" class="form-label fw-semibold">Nama Persyaratan <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @if ($errors->has('name')) is-invalid @endif" id="name" name="name" value="{{ old('name') }}" placeholder="Kartu Tanda Penduduk" maxlength="150" required>
                    @if ($errors->has('name'))<div class="invalid-feedback">{{ $errors->first('name') }}</div>@endif
                </div>
                <div class="col-12">
                    <label for="description" class="form-label fw-semibold">Deskripsi</label>
                    <textarea class="form-control @if ($errors->has('description')) is-invalid @endif" id="description" name="description" rows="2" maxlength="1000">{{ old('description') }}</textarea>
                    @if ($errors->has('description'))<div class="invalid-feedback">{{ $errors->first('description') }}</div>@endif
                </div>
                <div class="col-md-3">
                    <label for="allowed_file_types" class="form-label fw-semibold">Format File <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @if ($errors->has('allowed_file_types')) is-invalid @endif" id="allowed_file_types" name="allowed_file_types" value="{{ old('allowed_file_types', 'pdf,jpg,jpeg,png') }}" maxlength="100" required>
                    @if ($errors->has('allowed_file_types'))<div class="invalid-feedback">{{ $errors->first('allowed_file_types') }}</div>@endif
                </div>
                <div class="col-md-2">
                    <label for="max_file_size" class="form-label fw-semibold">Maks. KB <span class="text-danger">*</span></label>
                    <input type="number" class="form-control @if ($errors->has('max_file_size')) is-invalid @endif" id="max_file_size" name="max_file_size" value="{{ old('max_file_size', 5120) }}" min="1" max="51200" required>
                    @if ($errors->has('max_file_size'))<div class="invalid-feedback">{{ $errors->first('max_file_size') }}</div>@endif
                </div>
                <div class="col-md-2">
                    <label for="sequence_number" class="form-label fw-semibold">Urutan</label>
                    <input type="number" class="form-control @if ($errors->has('sequence_number')) is-invalid @endif" id="sequence_number" name="sequence_number" value="{{ old('sequence_number', 0) }}" min="0" max="9999">
                    @if ($errors->has('sequence_number'))<div class="invalid-feedback">{{ $errors->first('sequence_number') }}</div>@endif
                </div>
                <div class="col-md-2 d-flex flex-column justify-content-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="is_required" name="is_required" @checked(old('is_required', true))>
                        <label class="form-check-label small" for="is_required">Wajib</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="is_active" name="is_active" @checked(old('is_active', true))>
                        <label class="form-check-label small" for="is_active">Aktif</label>
                    </div>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus-circle me-1"></i> Tambah Persyaratan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('apl01.requirements.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="filter-scheme" class="form-label small fw-semibold">Skema</label>
                    <select class="form-select" id="filter-scheme" name="scheme_id">
                        <option value="">Semua skema</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}" @selected((string) ($filters['scheme_id'] ?? '') === (string) $scheme->id)>{{ $scheme->name }} ({{ $scheme->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="filter-search" class="form-label small fw-semibold">Cari</label>
                    <input type="search" class="form-control" id="filter-search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama atau kode">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('apl01.requirements.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Persyaratan</span>
            <span class="badge text-bg-light fw-normal">{{ $requirements->total() }} persyaratan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">Skema</th>
                        <th scope="col">Urutan</th>
                        <th scope="col">Kode / Nama</th>
                        <th scope="col">Format / Maks.</th>
                        <th scope="col">Wajib</th>
                        <th scope="col">Aktif</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requirements as $requirement)
                        <tr>
                            <td class="small">
                                <div>{{ $requirement->scheme?->name }}</div>
                                <div class="text-muted font-monospace">{{ $requirement->scheme?->code }}</div>
                            </td>
                            <td class="small">{{ $requirement->sequence_number }}</td>
                            <td class="small">
                                <div class="fw-semibold">{{ $requirement->name }}</div>
                                <div class="text-muted font-monospace">{{ $requirement->code }}</div>
                            </td>
                            <td class="small">{{ strtoupper($requirement->allowed_file_types) }}<br>{{ number_format($requirement->max_file_size / 1024, 1) }} MB</td>
                            <td>{!! $requirement->is_required ? '<span class="badge text-bg-danger">Wajib</span>' : '<span class="badge text-bg-light text-dark">Opsional</span>' !!}</td>
                            <td>{!! $requirement->is_active ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' !!}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#edit-{{ $requirement->id }}" title="Ubah">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" action="{{ route('apl01.requirements.destroy', $requirement) }}" class="d-inline" onsubmit="return confirm('Hapus persyaratan ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <tr class="collapse" id="edit-{{ $requirement->id }}">
                            <td colspan="7" class="bg-light">
                                <form method="POST" action="{{ route('apl01.requirements.update', $requirement) }}" class="row g-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="scheme_id" value="{{ $requirement->scheme_id }}">
                                    <div class="col-md-2">
                                        <label class="form-label small">Kode</label>
                                        <input type="text" class="form-control form-control-sm" name="code" value="{{ $requirement->code }}" required maxlength="50">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small">Nama</label>
                                        <input type="text" class="form-control form-control-sm" name="name" value="{{ $requirement->name }}" required maxlength="150">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label small">Format</label>
                                        <input type="text" class="form-control form-control-sm" name="allowed_file_types" value="{{ $requirement->allowed_file_types }}" required maxlength="100">
                                    </div>
                                    <div class="col-md-1">
                                        <label class="form-label small">Maks. KB</label>
                                        <input type="number" class="form-control form-control-sm" name="max_file_size" value="{{ $requirement->max_file_size }}" required min="1" max="51200">
                                    </div>
                                    <div class="col-md-1">
                                        <label class="form-label small">Urutan</label>
                                        <input type="number" class="form-control form-control-sm" name="sequence_number" value="{{ $requirement->sequence_number }}" min="0" max="9999">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small">Deskripsi</label>
                                        <input type="text" class="form-control form-control-sm" name="description" value="{{ $requirement->description }}" maxlength="1000">
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" value="1" name="is_required" id="required-{{ $requirement->id }}" @checked($requirement->is_required)>
                                            <label class="form-check-label small" for="required-{{ $requirement->id }}">Wajib</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" value="1" name="is_active" id="active-{{ $requirement->id }}" @checked($requirement->is_active)>
                                            <label class="form-check-label small" for="active-{{ $requirement->id }}">Aktif</label>
                                        </div>
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end">
                                        <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-save me-1"></i> Simpan</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-list-check fs-2 d-block mb-2"></i>
                                Belum ada persyaratan APL-01 yang dikonfigurasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requirements->hasPages())
            <div class="card-footer bg-white">{{ $requirements->links() }}</div>
        @endif
    </div>
@endsection
