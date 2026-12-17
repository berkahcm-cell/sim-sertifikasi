@extends('layouts.app')

@section('title', 'Hasil Asesmen Saya')

@section('page-header')
    <x-page-header title="Hasil Asesmen Saya" subtitle="Susun penilaian K/BK dan rekomendasi untuk asesmen yang ditugaskan kepada Anda.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Hasil Asesmen Saya'],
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
            ['label' => 'Total Laporan', 'value' => $stats['total'], 'color' => 'primary'],
            ['label' => 'Sedang Disusun', 'value' => $stats['in_progress'], 'color' => 'info'],
            ['label' => 'Belum Diajukan', 'value' => $stats['not_submitted'], 'color' => 'secondary'],
            ['label' => 'Dikembalikan', 'value' => $stats['returned'], 'color' => 'warning'],
            ['label' => 'Sudah Diajukan', 'value' => $stats['submitted'], 'color' => 'success'],
        ] as $stat)
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card sim-card h-100">
                    <div class="card-body">
                        <div class="text-muted small">{{ $stat['label'] }}</div>
                        <div class="fs-4 fw-semibold text-{{ $stat['color'] }}">{{ $stat['value'] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold">Status laporan</label>
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Dari</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Sampai</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-12 col-md-2">
                    <button class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3">
        @forelse ($executions as $execution)
            @php($result = $execution->resultRecord)
            <div class="col-12 col-lg-6">
                <div class="card sim-card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2">
                        <span class="font-monospace small">{{ $execution->execution_number }}</span>
                        @if ($result)
                            <span class="badge text-bg-{{ $result->result_status?->badgeClass() ?? 'secondary' }}">{{ $result->result_status?->label() ?? '-' }}</span>
                        @else
                            <span class="badge text-bg-secondary">Belum ada laporan</span>
                        @endif
                    </div>
                    <div class="card-body">
                        <h6 class="mb-1">{{ $execution->applicant?->name ?? '-' }}</h6>
                        <div class="small text-muted mb-2">{{ $execution->scheme?->name ?? '-' }}</div>
                        <div class="row g-2 small">
                            <div class="col-12"><i class="bi bi-calendar3 me-1"></i> {{ $execution->schedule?->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                            <div class="col-12"><i class="bi bi-geo-alt me-1"></i> {{ $execution->schedule?->tuk?->name ?? '-' }}</div>
                            <div class="col-12"><i class="bi bi-clipboard-data me-1"></i> Rekomendasi: {{ $result?->assessor_recommendation?->label() ?? 'Belum ditetapkan' }}</div>
                        </div>
                    </div>
                    <div class="card-footer bg-white text-end">
                        <a href="{{ route('assessment-results.open', $execution) }}" class="btn btn-sm btn-primary">
                            {{ $result ? 'Buka Laporan' : 'Buat Laporan' }}
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card sim-card">
                    <div class="card-body text-center text-muted py-4">Belum ada penugasan asesmen.</div>
                </div>
            </div>
        @endforelse
    </div>

    @if ($executions->hasPages())
        <div class="mt-3">{{ $executions->links() }}</div>
    @endif
@endsection
