@extends('layouts.app')

@section('title', 'Manajemen TUK')

@section('page-header')
    <x-page-header title="Manajemen TUK" subtitle="Kelola profil, fasilitas, dokumen, dan status Tempat Uji Kompetensi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen TUK'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @can('create', \App\Modules\TUKManagement\Models\Tuk::class)
                <a href="{{ route('tuks.create') }}" class="btn btn-primary">
                    <i class="bi bi-geo-alt me-1"></i> Tambah TUK
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('tuks.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-4">
                    <label for="search" class="form-label small fw-semibold">Cari</label>
                    <input type="search" class="form-control" id="search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="Nama, kode, email, PIC, atau mitra">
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
                    <label for="type" class="form-label small fw-semibold">Jenis TUK</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">Semua jenis</option>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="mitra_id" class="form-label small fw-semibold">Mitra</label>
                    <select class="form-select" id="mitra_id" name="mitra_id">
                        <option value="">Semua mitra</option>
                        @foreach ($mitraOptions as $mitra)
                            <option value="{{ $mitra->id }}" @selected((string) ($filters['mitra_id'] ?? '') === (string) $mitra->id)>
                                {{ $mitra->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('tuks.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar TUK</span>
            <span class="badge text-bg-light fw-normal">{{ $tuks->total() }} TUK</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <x-sort-header label="Kode" column="code" />
                        <x-sort-header label="Nama TUK" column="name" />
                        <th scope="col">Mitra Induk</th>
                        <th scope="col">Wilayah</th>
                        <th scope="col">Fasilitas</th>
                        <th scope="col">Dokumen</th>
                        <x-sort-header label="Status" column="status" />
                        <x-sort-header label="Berlaku s.d." column="valid_until" />
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tuks as $tuk)
                        <tr>
                            <td class="text-muted">{{ $tuks->firstItem() + $loop->index }}</td>
                            <td><span class="font-monospace small">{{ $tuk->code }}</span></td>
                            <td>
                                <a href="{{ route('tuks.show', $tuk) }}" class="fw-semibold text-decoration-none">{{ $tuk->name }}</a>
                                <div class="small text-muted">{{ $tuk->type ? (config('sim_serti.tuk_types.'.$tuk->type) ?? $tuk->type) : 'Jenis belum diisi' }}</div>
                            </td>
                            <td class="small">
                                @if ($tuk->mitra)
                                    <span class="text-decoration-none">{{ $tuk->mitra->name }}</span>
                                    <div class="text-muted font-monospace">{{ $tuk->mitra->code }}</div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="small">
                                <div>{{ $tuk->city ?: '-' }}</div>
                                <div class="text-muted">{{ $tuk->province ?: '' }}</div>
                            </td>
                            <td class="small text-center">{{ $tuk->facility_items_count }}</td>
                            <td class="small text-center">{{ $tuk->documents_count }}</td>
                            <td><x-tuk-status :status="$tuk->status" /></td>
                            <td class="small text-nowrap">{{ $tuk->valid_until?->format('d-m-Y') ?? '-' }}</td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('tuks.show', $tuk) }}" class="btn btn-outline-secondary" title="Detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @can('update', $tuk)
                                        <a href="{{ route('tuks.edit', $tuk) }}" class="btn btn-outline-secondary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endcan
                                    <a href="{{ route('tuks.facilities.index', $tuk) }}" class="btn btn-outline-secondary" title="Fasilitas">
                                        <i class="bi bi-tools"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">
                                <i class="bi bi-geo-alt fs-2 d-block mb-2"></i>
                                Data TUK belum tersedia atau tidak sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($tuks->hasPages())
            <div class="card-footer bg-white">
                {{ $tuks->links() }}
            </div>
        @endif
    </div>
@endsection
