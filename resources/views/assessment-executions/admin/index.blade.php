@extends('layouts.app')

@section('title', 'Pelaksanaan Asesmen')

@section('page-header')
    <x-page-header title="Pelaksanaan Asesmen" subtitle="Pantau pelaksanaan asesmen, kelengkapan dokumentasi, dan status penyerahan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Pelaksanaan Asesmen'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-3">
        @foreach ([
            ['label' => 'Total', 'value' => $stats['total'], 'icon' => 'bi-clipboard2-check', 'color' => 'primary'],
            ['label' => 'Belum Dimulai', 'value' => $stats['not_started'], 'icon' => 'bi-hourglass', 'color' => 'secondary'],
            ['label' => 'Berjalan', 'value' => $stats['in_progress'], 'icon' => 'bi-play-circle', 'color' => 'info'],
            ['label' => 'Diserahkan', 'value' => $stats['submitted'], 'icon' => 'bi-send-check', 'color' => 'primary'],
            ['label' => 'Dikembalikan', 'value' => $stats['returned'], 'icon' => 'bi-arrow-return-left', 'color' => 'warning'],
            ['label' => 'Selesai', 'value' => $stats['completed'], 'icon' => 'bi-check2-circle', 'color' => 'success'],
        ] as $stat)
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card sim-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted small">{{ $stat['label'] }}</div>
                                <div class="fs-4 fw-semibold">{{ $stat['value'] }}</div>
                            </div>
                            <i class="bi {{ $stat['icon'] }} fs-4 text-{{ $stat['color'] }}"></i>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold">Cari</label>
                    <input type="text" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Nomor pelaksanaan / asesi / pendaftaran">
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
                    <label class="form-label small fw-semibold">Dokumentasi</label>
                    <select name="documentation_status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($documentationStatuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['documentation_status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Skema</label>
                    <select name="scheme_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}" @selected(($filters['scheme_id'] ?? '') == $scheme->id)>{{ $scheme->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Dari Tanggal</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-12 col-md-1">
                    <button class="btn btn-primary w-100"><i class="bi bi-funnel"></i></button>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Asesi / Pendaftaran</th>
                        <th>Skema</th>
                        <th>Jadwal</th>
                        <th>Asesor</th>
                        <th>Status</th>
                        <th>Dokumentasi</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($executions as $execution)
                        <tr>
                            <td class="font-monospace small">{{ $execution->execution_number }}</td>
                            <td class="small">
                                <div class="fw-semibold">{{ $execution->applicant?->name ?? '-' }}</div>
                                <div class="text-muted font-monospace">{{ $execution->registration?->registration_number ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $execution->scheme?->name ?? '-' }}</td>
                            <td class="small">
                                <div>{{ $execution->schedule?->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                                <div class="text-muted">{{ $execution->schedule?->tuk?->name ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $execution->leadAssessor?->user?->name ?? '-' }}</td>
                            <td><span class="badge text-bg-{{ $execution->status?->badgeClass() ?? 'secondary' }}">{{ $execution->status?->label() ?? '-' }}</span></td>
                            <td><span class="badge text-bg-{{ $execution->documentation_status?->badgeClass() ?? 'secondary' }}">{{ $execution->documentation_status?->label() ?? '-' }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('assessment-executions.show', $execution) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada pelaksanaan asesmen.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($executions->hasPages())
            <div class="card-footer bg-white">{{ $executions->links() }}</div>
        @endif
    </div>
@endsection
