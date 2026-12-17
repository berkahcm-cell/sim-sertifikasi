@extends('layouts.app')

@section('title', 'Keputusan Sertifikasi')

@section('page-header')
    <x-page-header title="Keputusan Sertifikasi" subtitle="Keputusan sertifikasi dikelola manual dari laporan hasil asesmen yang lengkap; terpisah dari K/BK, rekomendasi asesor, dan penerbitan sertifikat.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Keputusan Sertifikasi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($can['export'])
                <a href="{{ route('certification-decisions.export', request()->query()) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-download me-1"></i> Ekspor CSV
                </a>
            @endif
            @if ($can['create'])
                <a href="{{ route('certification-decisions.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Buat Draf Keputusan
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-3">
        @foreach ([
            ['label' => 'Total Keputusan', 'value' => $stats['total'], 'icon' => 'bi-check2-square', 'color' => 'primary'],
            ['label' => 'Draf', 'value' => $stats['draft'], 'icon' => 'bi-pencil-square', 'color' => 'secondary'],
            ['label' => 'Dalam Review', 'value' => $stats['in_review'], 'icon' => 'bi-hourglass-split', 'color' => 'info'],
            ['label' => 'Dikembalikan / Ditunda', 'value' => $stats['returned'], 'icon' => 'bi-arrow-return-left', 'color' => 'warning'],
            ['label' => 'Kompeten', 'value' => $stats['competent'], 'icon' => 'bi-patch-check', 'color' => 'success'],
            ['label' => 'Belum Kompeten', 'value' => $stats['not_yet_competent'], 'icon' => 'bi-x-octagon', 'color' => 'danger'],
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
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">Cari</label>
                    <input type="text" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Nomor keputusan / pendaftaran / asesi">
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
                    <label class="form-label small fw-semibold">Rekomendasi Asesor</label>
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
                    <label class="form-label small fw-semibold">Dari Tanggal</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Sampai Tanggal</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <button class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                </div>
                <div class="col-6 col-md-2">
                    <a href="{{ route('certification-decisions.index') }}" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nomor Keputusan</th>
                        <th>Asesi / Pendaftaran</th>
                        <th>Skema</th>
                        <th>TUK / Mitra</th>
                        <th>Rekomendasi Asesor</th>
                        <th>Status Keputusan</th>
                        <th>Pengambil Keputusan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($decisions as $decision)
                        <tr>
                            <td class="font-monospace small">
                                <div>{{ $decision->decision_number ?? '-' }}</div>
                                <div class="text-muted">Versi {{ $decision->version_number }}</div>
                                @if (! $decision->is_current)
                                    <span class="badge text-bg-secondary">Riwayat</span>
                                @endif
                            </td>
                            <td class="small">
                                <div class="fw-semibold">{{ $decision->registration?->applicant?->name ?? $decision->applicant?->name ?? '-' }}</div>
                                <div class="text-muted font-monospace">{{ $decision->registration?->registration_number ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $decision->scheme?->name ?? '-' }}</div>
                                <div class="text-muted">v{{ $decision->schemeVersion?->version ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $decision->tuk?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $decision->mitra?->name ?? '-' }}</div>
                            </td>
                            <td>
                                <span class="badge text-bg-{{ $decision->assessor_recommendation?->badgeClass() ?? 'secondary' }}">
                                    {{ $decision->assessor_recommendation?->label() ?? '-' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge text-bg-{{ $decision->decision_status?->badgeClass() ?? 'secondary' }}">
                                    {{ $decision->decision_status?->label() ?? '-' }}
                                </span>
                            </td>
                            <td class="small">
                                {{ $decision->decider?->name ?? $decision->assignedDecider?->name ?? '-' }}
                            </td>
                            <td class="text-end">
                                <a href="{{ route('certification-decisions.show', $decision) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada keputusan sertifikasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($decisions->hasPages())
            <div class="card-footer bg-white">{{ $decisions->links() }}</div>
        @endif
    </div>
@endsection
