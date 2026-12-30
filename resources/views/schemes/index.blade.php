@extends('layouts.app')

@section('title', 'Manajemen Skema Sertifikasi')

@section('page-header')
    <x-page-header title="Manajemen Skema Sertifikasi" subtitle="Kelola identitas, masa berlaku, status, versi, dan dokumen skema sertifikasi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Skema Sertifikasi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('import', \App\Modules\SchemeManagement\Models\CompetencyUnit::class)
                <a href="{{ route('competency-units.import') }}" class="btn btn-outline-primary">
                    <i class="bi bi-upload me-1"></i> Import Skema &amp; Unit
                </a>
            @endcan
            @can('create', \App\Modules\SchemeManagement\Models\Scheme::class)
                <a href="{{ route('schemes.create') }}" class="btn btn-primary">
                    <i class="bi bi-journal-plus me-1"></i> Tambah Skema
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('schemes.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-5">
                    <label for="search" class="form-label small fw-semibold">Cari</label>
                    <input type="search" class="form-control" id="search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="Kode, nama, nomor dokumen, atau deskripsi">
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
                <div class="col-6 col-lg-2">
                    <label for="type" class="form-label small fw-semibold">Jenis</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">Semua jenis</option>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('schemes.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Skema Sertifikasi</span>
            <span class="badge text-bg-light fw-normal">{{ $schemes->total() }} skema</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <x-sort-header label="Kode" column="code" />
                        <x-sort-header label="Nama Skema" column="name" />
                        <th scope="col">Versi</th>
                        <x-sort-header label="Status" column="status" />
                        <x-sort-header label="Berlaku" column="effective_from" />
                        <th scope="col" class="text-center">Dokumen</th>
                        <th scope="col" class="text-center">Unit</th>
                        <th scope="col" class="text-center">Asesor</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($schemes as $scheme)
                        <tr>
                            <td class="text-muted">{{ $schemes->firstItem() + $loop->index }}</td>
                            <td><span class="font-monospace small">{{ $scheme->code }}</span></td>
                            <td>
                                <a href="{{ route('schemes.show', $scheme) }}" class="fw-semibold text-decoration-none">{{ $scheme->name }}</a>
                                <div class="small text-muted">
                                    {{ $scheme->type ? (config('sim_serti.scheme_types.'.$scheme->type) ?? $scheme->type) : 'Jenis belum diisi' }}
                                    @if ($scheme->document_number)
                                        &middot; {{ $scheme->document_number }}
                                    @endif
                                </div>
                            </td>
                            <td class="small font-monospace">{{ $scheme->version }}</td>
                            <td><x-scheme-status :status="$scheme->status" /></td>
                            <td class="small text-nowrap">
                                <div>{{ $scheme->effective_from?->format('d-m-Y') ?? '-' }}</div>
                                <div class="text-muted">s.d. {{ $scheme->effective_until?->format('d-m-Y') ?? '-' }}</div>
                            </td>
                            <td class="small text-center">{{ $scheme->documents_count }}</td>
                            <td class="small text-center">{{ $scheme->competency_units_count }}</td>
                            <td class="small text-center">{{ $scheme->assessor_schemes_count }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('schemes.show', $scheme) }}" class="btn btn-outline-secondary" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @can('update', $scheme)
                                        <a href="{{ route('schemes.edit', $scheme) }}" class="btn btn-outline-secondary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan
                                    <a href="{{ route('schemes.documents.index', $scheme) }}" class="btn btn-outline-secondary" title="Dokumen">
                                        <i class="bi bi-folder2-open"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">
                                <i class="bi bi-journal-x fs-2 d-block mb-2"></i>
                                Data skema belum tersedia atau tidak sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($schemes->hasPages())
            <div class="card-footer bg-white">
                {{ $schemes->links() }}
            </div>
        @endif
    </div>
@endsection
