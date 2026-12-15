@extends('layouts.app')

@section('title', 'Instrumen Asesmen')

@section('page-header')
    <x-page-header title="Instrumen Asesmen" subtitle="Kelola master instrumen asesmen per skema dan versi skema.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Instrumen Asesmen'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($canManage)
                <a href="{{ route('assessment-instruments.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Instrumen Baru</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold">Cari</label>
                    <input name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Kode atau judul">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold">Skema</label>
                    <select name="scheme_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}" @selected(($filters['scheme_id'] ?? '') == $scheme->id)>{{ $scheme->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Jenis</label>
                    <select name="instrument_type" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['instrument_type'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <button class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Kode</th><th>Judul</th><th>Skema</th><th>Jenis</th><th>Versi</th><th>Status</th><th>Seksi</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($instruments as $instrument)
                        <tr>
                            <td class="font-monospace small">{{ $instrument->code }}</td>
                            <td class="small">{{ $instrument->title }}</td>
                            <td class="small">{{ $instrument->scheme?->name ?? '-' }}<div class="text-muted">{{ $instrument->schemeVersion?->version ?? 'Semua versi' }}</div></td>
                            <td class="small">{{ $instrument->typeLabel() }}</td>
                            <td class="small">{{ $instrument->version }}</td>
                            <td><span class="badge text-bg-{{ $instrument->status?->badgeClass() ?? 'secondary' }}">{{ $instrument->status?->label() ?? ($instrument->is_active ? 'Aktif' : 'Nonaktif') }}</span></td>
                            <td class="small">{{ $instrument->sections_count }}</td>
                            <td class="text-end">
                                <a href="{{ route('assessment-instruments.show', $instrument) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                @if ($canManage)
                                    <a href="{{ route('assessment-instruments.edit', $instrument) }}" class="btn btn-sm btn-outline-secondary">Ubah</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada instrumen asesmen.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($instruments->hasPages())
            <div class="card-footer bg-white">{{ $instruments->links() }}</div>
        @endif
    </div>
@endsection
