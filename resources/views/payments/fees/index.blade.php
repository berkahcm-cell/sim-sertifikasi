@extends('layouts.app')

@section('title', 'Tarif Sertifikasi')

@section('page-header')
    <x-page-header title="Tarif Sertifikasi" subtitle="Kelola tarif per skema dan override Mitra. Tarif yang sudah dipakai invoice tidak dapat diubah; nonaktifkan lalu buat tarif baru.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Tarif Sertifikasi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($can['create'])
                <a href="{{ route('admin.certification-fees.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Tarif
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold">Cari Nama Tarif</label>
                    <input type="text" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}">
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
                    <label class="form-label small fw-semibold">Mitra</label>
                    <select name="mitra_id" class="form-select">
                        <option value="">Semua / Global</option>
                        @foreach ($mitras as $mitra)
                            <option value="{{ $mitra->id }}" @selected(($filters['mitra_id'] ?? '') == $mitra->id)>{{ $mitra->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('admin.certification-fees.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nama Tarif</th>
                        <th>Skema</th>
                        <th>Mitra</th>
                        <th class="text-end">Nominal</th>
                        <th>Berlaku</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($fees as $fee)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $fee->fee_name }}</div>
                                <div class="small text-muted">{{ $fee->fee_description }}</div>
                            </td>
                            <td class="small">{{ $fee->scheme?->name ?? '-' }}</td>
                            <td class="small">{{ $fee->mitra?->name ?? 'Global (semua Mitra)' }}</td>
                            <td class="text-end">Rp{{ number_format((float) $fee->amount, 0, ',', '.') }}</td>
                            <td class="small">
                                {{ $fee->effective_from?->format('d-m-Y') ?? '-' }}
                                &ndash;
                                {{ $fee->effective_until?->format('d-m-Y') ?? 'Seterusnya' }}
                            </td>
                            <td>
                                <span class="badge text-bg-{{ $fee->status?->badgeClass() ?? 'secondary' }}">
                                    {{ $fee->status?->label() ?? '-' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    @can('update', $fee)
                                        <a href="{{ route('admin.certification-fees.edit', $fee) }}" class="btn btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    @endcan
                                    @can('deactivate', $fee)
                                        @if ($fee->status === \App\Enums\CertificationFeeStatus::Active)
                                            <form method="POST" action="{{ route('admin.certification-fees.deactivate', $fee) }}">
                                                @csrf
                                                <button class="btn btn-outline-warning" title="Nonaktifkan"><i class="bi bi-pause-circle"></i></button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.certification-fees.activate', $fee) }}">
                                                @csrf
                                                <button class="btn btn-outline-success" title="Aktifkan"><i class="bi bi-play-circle"></i></button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada tarif sertifikasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($fees->hasPages())
            <div class="card-footer">{{ $fees->links() }}</div>
        @endif
    </div>
@endsection
