@extends('layouts.app')

@section('title', 'Manajemen Unit Kompetensi')

@section('page-header')
    <x-page-header title="Manajemen Unit Kompetensi" subtitle="Kelola unit, elemen kompetensi, dan kriteria unjuk kerja (KUK) yang terikat pada skema sertifikasi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Unit Kompetensi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('import', \App\Modules\SchemeManagement\Models\CompetencyUnit::class)
                <a href="{{ route('competency-units.import') }}" class="btn btn-outline-primary">
                    <i class="bi bi-upload me-1"></i> Import
                </a>
            @endcan
            @can('export', \App\Modules\SchemeManagement\Models\CompetencyUnit::class)
                <a href="{{ route('competency-units.export.units') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-download me-1"></i> Export Unit
                </a>
                <a href="{{ route('competency-units.export.hierarchy') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-diagram-3 me-1"></i> Export Hierarki
                </a>
            @endcan
            @can('create', \App\Modules\SchemeManagement\Models\CompetencyUnit::class)
                <a href="{{ route('competency-units.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Unit
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('competency-units.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-5">
                    <label for="search" class="form-label small fw-semibold">Cari</label>
                    <input type="search" class="form-control" id="search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="Kode, judul, deskripsi, atau standar kompetensi">
                </div>
                <div class="col-6 col-lg-3">
                    <label for="scheme_id" class="form-label small fw-semibold">Skema</label>
                    <select class="form-select" id="scheme_id" name="scheme_id">
                        <option value="">Semua skema</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}" @selected((int) ($filters['scheme_id'] ?? 0) === $scheme->id)>
                                {{ $scheme->code }} - {{ $scheme->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="status" class="form-label small fw-semibold">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('competency-units.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Unit Kompetensi</span>
            <span class="badge text-bg-light fw-normal">{{ $units->total() }} unit</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <th scope="col">Kode Unit</th>
                        <th scope="col">Judul Unit</th>
                        <th scope="col">Skema</th>
                        <th scope="col" class="text-center">Urutan</th>
                        <th scope="col" class="text-center">Elemen</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($units as $unit)
                        <tr>
                            <td class="text-muted">{{ $units->firstItem() + $loop->index }}</td>
                            <td><span class="font-monospace small">{{ $unit->code }}</span></td>
                            <td>
                                <a href="{{ route('competency-units.show', $unit) }}" class="fw-semibold text-decoration-none">{{ $unit->title }}</a>
                                @if ($unit->standard_reference)
                                    <div class="small text-muted">{{ $unit->standard_reference }}@if ($unit->standard_version) &middot; {{ $unit->standard_version }}@endif</div>
                                @endif
                            </td>
                            <td class="small">
                                @if ($unit->scheme)
                                    <a href="{{ route('schemes.show', $unit->scheme) }}" class="text-decoration-none">{{ $unit->scheme->name }}</a>
                                    <div class="text-muted font-monospace">{{ $unit->scheme->code }}</div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="small text-center">{{ $unit->sort_order }}</td>
                            <td class="small text-center">{{ $unit->elements_count }}</td>
                            <td><x-competency-unit-status :status="$unit->status" /></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('competency-units.show', $unit) }}" class="btn btn-outline-secondary" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @can('update', $unit)
                                        <a href="{{ route('competency-units.edit', $unit) }}" class="btn btn-outline-secondary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-diagram-3 fs-2 d-block mb-2"></i>
                                Data unit kompetensi belum tersedia atau tidak sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($units->hasPages())
            <div class="card-footer bg-white">{{ $units->links() }}</div>
        @endif
    </div>
@endsection
