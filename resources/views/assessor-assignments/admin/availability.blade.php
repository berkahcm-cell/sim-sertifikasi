@extends('layouts.app')

@section('title', 'Ketersediaan Asesor')

@section('page-header')
    <x-page-header title="Ketersediaan Asesor" subtitle="Catat periode cuti, blokir, atau ketidaksediaan asesor agar pemeriksaan benturan penugasan akurat.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Penugasan Asesor', 'url' => route('assessor-assignments.index')],
                ['label' => 'Ketersediaan Asesor'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessor-assignments.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card sim-card mb-3">
        <div class="card-header">Tambah Ketersediaan</div>
        <div class="card-body">
            <form method="POST" action="{{ route('assessor-assignments.availability.store') }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-12 col-md-3">
                    <label for="assessor_id" class="form-label small fw-semibold">Asesor</label>
                    <select class="form-select" id="assessor_id" name="assessor_id" required>
                        <option value="">Pilih asesor</option>
                        @foreach ($assessors as $assessor)
                            <option value="{{ $assessor->id }}" @selected((string) old('assessor_id') === (string) $assessor->id)>{{ $assessor->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="availability_date" class="form-label small fw-semibold">Tanggal</label>
                    <input type="date" class="form-control" id="availability_date" name="availability_date" value="{{ old('availability_date') }}" required>
                </div>
                <div class="col-6 col-md-2">
                    <label for="start_time" class="form-label small fw-semibold">Mulai</label>
                    <input type="time" class="form-control" id="start_time" name="start_time" value="{{ old('start_time') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label for="end_time" class="form-label small fw-semibold">Selesai</label>
                    <input type="time" class="form-control" id="end_time" name="end_time" value="{{ old('end_time') }}">
                </div>
                <div class="col-6 col-md-3">
                    <label for="status" class="form-label small fw-semibold">Status</label>
                    <select class="form-select" id="status" name="status" required>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-7">
                    <label for="notes" class="form-label small fw-semibold">Catatan</label>
                    <input type="text" class="form-control" id="notes" name="notes" value="{{ old('notes') }}" placeholder="Contoh: cuti tahunan atau tugas luar kota">
                </div>
                <div class="col-12 col-md-3">
                    <button class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i> Simpan</button>
                </div>
            </form>
            <div class="small text-muted mt-2">Kosongkan waktu mulai dan selesai untuk memblokir seluruh hari.</div>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('assessor-assignments.availability') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label for="filter-assessor" class="form-label small fw-semibold">Asesor</label>
                    <select class="form-select" id="filter-assessor" name="assessor_id">
                        <option value="">Semua asesor</option>
                        @foreach ($assessors as $assessor)
                            <option value="{{ $assessor->id }}" @selected((string) ($filters['assessor_id'] ?? '') === (string) $assessor->id)>{{ $assessor->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="filter-status" class="form-label small fw-semibold">Status</label>
                    <select class="form-select" id="filter-status" name="status">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="filter-from" class="form-label small fw-semibold">Dari</label>
                    <input type="date" class="form-control" id="filter-from" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <label for="filter-to" class="form-label small fw-semibold">Sampai</label>
                    <input type="date" class="form-control" id="filter-to" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-6 col-md-3">
                    <button class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Ketersediaan</span>
            <span class="badge text-bg-light fw-normal">{{ $entries->total() }} catatan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th>Asesor</th>
                        <th>Tanggal</th>
                        <th>Waktu</th>
                        <th>Status</th>
                        <th>Catatan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td class="small">
                                <div class="fw-semibold">{{ $entry->assessor?->displayName() ?? '-' }}</div>
                                <div class="text-muted font-monospace">{{ $entry->assessor?->registration_number ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $entry->availability_date?->format('d-m-Y') }}</td>
                            <td class="small">{{ $entry->start_time ? substr($entry->start_time, 0, 5).' - '.substr((string) $entry->end_time, 0, 5) : 'Sepanjang hari' }}</td>
                            <td><span class="badge text-bg-{{ $entry->status->badgeClass() }}">{{ $entry->status->label() }}</span></td>
                            <td class="small text-muted">{{ $entry->notes ?: '-' }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('assessor-assignments.availability.destroy', $entry) }}" onsubmit="return confirm('Hapus catatan ketersediaan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">Belum ada catatan ketersediaan asesor.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($entries->hasPages())
            <div class="card-footer bg-white">{{ $entries->links() }}</div>
        @endif
    </div>
@endsection
