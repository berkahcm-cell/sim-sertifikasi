@extends('layouts.app')

@section('title', 'Manajemen Mitra')

@section('page-header')
    <x-page-header title="Manajemen Mitra" subtitle="Kelola identitas, legalitas, kerja sama, dokumen, dan akun Admin Mitra.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Mitra'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('create', \App\Modules\PartnerManagement\Models\Mitra::class)
                <a href="{{ route('mitras.create') }}" class="btn btn-primary">
                    <i class="bi bi-building-add me-1"></i> Tambah Mitra
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('mitras.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-4">
                    <label for="search" class="form-label small fw-semibold">Cari</label>
                    <input type="search" class="form-control" id="search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="Nama, kode, email, legalitas, atau PIC">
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
                    <label for="institution_type" class="form-label small fw-semibold">Jenis Lembaga</label>
                    <select class="form-select" id="institution_type" name="institution_type">
                        <option value="">Semua jenis</option>
                        @foreach ($institutionTypes as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['institution_type'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('mitras.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Mitra</span>
            <span class="badge text-bg-light fw-normal">{{ $mitras->total() }} mitra</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <x-sort-header label="Kode" column="code" />
                        <x-sort-header label="Nama Mitra" column="name" />
                        <th scope="col">Jenis Lembaga</th>
                        <th scope="col">Wilayah</th>
                        <th scope="col">PIC</th>
                        <th scope="col">TUK</th>
                        <x-sort-header label="Status" column="status" />
                        <x-sort-header label="Akhir Kerja Sama" column="cooperation_ended_at" />
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mitras as $mitra)
                        <tr>
                            <td class="text-muted">{{ $mitras->firstItem() + $loop->index }}</td>
                            <td><span class="font-monospace small">{{ $mitra->code }}</span></td>
                            <td>
                                <a href="{{ route('mitras.show', $mitra) }}" class="fw-semibold text-decoration-none">{{ $mitra->name }}</a>
                                @if ($mitra->legal_name)
                                    <div class="small text-muted">{{ $mitra->legal_name }}</div>
                                @endif
                            </td>
                            <td class="small">{{ $mitra->institution_type ?: '-' }}</td>
                            <td class="small">
                                <div>{{ $mitra->city ?: '-' }}</div>
                                <div class="text-muted">{{ $mitra->province ?: '' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $mitra->contact_person ?: '-' }}</div>
                                <div class="text-muted">{{ $mitra->contact_phone ?: '' }}</div>
                            </td>
                            <td class="small">
                                @if ($mitra->tuk)
                                    <span class="text-success"><i class="bi bi-check-circle me-1"></i>{{ $mitra->tuk->name }}</span>
                                @else
                                    <span class="text-muted">Belum terdaftar</span>
                                @endif
                            </td>
                            <td><x-mitra-status :status="$mitra->status" /></td>
                            <td class="small">
                                {{ $mitra->cooperation_ended_at ? $mitra->cooperation_ended_at->format('d-m-Y') : '-' }}
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('mitras.show', $mitra) }}" class="btn btn-outline-secondary" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @can('update', $mitra)
                                        <a href="{{ route('mitras.edit', $mitra) }}" class="btn btn-outline-secondary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan
                                    <a href="{{ route('mitras.documents.index', $mitra) }}" class="btn btn-outline-secondary" title="Dokumen">
                                        <i class="bi bi-folder2-open"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">
                                <i class="bi bi-building fs-2 d-block mb-2"></i>
                                Data mitra belum tersedia atau tidak sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($mitras->hasPages())
            <div class="card-footer bg-white">
                {{ $mitras->links() }}
            </div>
        @endif
    </div>
@endsection
