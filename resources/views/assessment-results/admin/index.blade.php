@extends('layouts.app')

@section('title', 'Hasil Asesmen')

@section('page-header')
    <x-page-header title="Hasil Asesmen K/BK" subtitle="Pantau laporan hasil asesmen, rekomendasi asesor, dan status review administratif.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Hasil Asesmen'],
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
            ['label' => 'Total Laporan', 'value' => $stats['total'], 'icon' => 'bi-clipboard-data', 'color' => 'primary'],
            ['label' => 'Menunggu Review', 'value' => $stats['awaiting_review'], 'icon' => 'bi-hourglass-split', 'color' => 'info'],
            ['label' => 'Dikembalikan', 'value' => $stats['returned'], 'icon' => 'bi-arrow-return-left', 'color' => 'warning'],
            ['label' => 'Selesai Review', 'value' => $stats['reviewed'], 'icon' => 'bi-check2-circle', 'color' => 'success'],
            ['label' => 'Rekomendasi K', 'value' => $stats['competent'], 'icon' => 'bi-hand-thumbs-up', 'color' => 'success'],
            ['label' => 'Rekomendasi BK', 'value' => $stats['not_yet_competent'], 'icon' => 'bi-hand-thumbs-down', 'color' => 'danger'],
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
                    <input type="text" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Nomor laporan / asesi / pendaftaran">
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
                    <label class="form-label small fw-semibold">Rekomendasi</label>
                    <select name="recommendation" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($recommendations as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['recommendation'] ?? '') === $value)>{{ $label }}</option>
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
                    <label class="form-label small fw-semibold">TUK</label>
                    <select name="tuk_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($tuks as $tuk)
                            <option value="{{ $tuk->id }}" @selected(($filters['tuk_id'] ?? '') == $tuk->id)>{{ $tuk->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Asesor</label>
                    <select name="assessor_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($assessors as $assessor)
                            <option value="{{ $assessor->id }}" @selected(($filters['assessor_id'] ?? '') == $assessor->id)>{{ $assessor->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Dari Tanggal</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Sampai Tanggal</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-12 col-md-2">
                    <button class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nomor Laporan</th>
                        <th>Asesi / Pendaftaran</th>
                        <th>Skema</th>
                        <th>TUK / Tanggal</th>
                        <th>Asesor Utama</th>
                        <th>Rekomendasi</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($results as $result)
                        <tr>
                            <td class="font-monospace small">
                                <div>{{ $result->result_number ?? '-' }}</div>
                                <div class="text-muted">{{ $result->execution?->execution_number ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold">{{ $result->registration?->applicant?->name ?? $result->execution?->applicant?->name ?? '-' }}</div>
                                <div class="text-muted font-monospace">{{ $result->registration?->registration_number ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $result->scheme?->name ?? '-' }}</td>
                            <td class="small">
                                <div>{{ $result->execution?->schedule?->tuk?->name ?? $result->registration?->tuk?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $result->execution?->schedule?->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $result->leadAssessor?->user?->name ?? $result->leadAssessor?->name ?? '-' }}</td>
                            <td>
                                <span class="badge text-bg-{{ $result->assessor_recommendation?->badgeClass() ?? 'secondary' }}">
                                    {{ $result->assessor_recommendation?->label() ?? '-' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge text-bg-{{ $result->result_status?->badgeClass() ?? 'secondary' }}">
                                    {{ $result->result_status?->label() ?? '-' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('assessment-results.show', $result) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada laporan hasil asesmen.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($results->hasPages())
            <div class="card-footer bg-white">{{ $results->links() }}</div>
        @endif
    </div>
@endsection
