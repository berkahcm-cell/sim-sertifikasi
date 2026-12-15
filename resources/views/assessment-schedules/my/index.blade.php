@extends('layouts.app')

@section('title', 'Jadwal Asesmen Saya')

@section('page-header')
    <x-page-header title="Jadwal Asesmen Saya" subtitle="Lihat jadwal asesmen yang Anda ikuti. Jadwal bersifat informasi dan tidak dapat diubah langsung oleh Asesi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Jadwal Asesmen Saya'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @if ($nextSchedule)
        <div class="card sim-card mb-3 border-primary">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <div class="small text-uppercase text-primary fw-semibold mb-1">Jadwal Berikutnya</div>
                        <h5 class="mb-1">{{ $nextSchedule->displayTitle() }}</h5>
                        <div class="small text-muted">
                            {{ $nextSchedule->assessment_date?->format('d-m-Y') }} &middot;
                            {{ substr((string) $nextSchedule->start_time, 0, 5) }} - {{ substr((string) $nextSchedule->end_time, 0, 5) }} &middot;
                            {{ $nextSchedule->tuk?->name ?? $nextSchedule->tuk_name_snapshot ?? '-' }}
                        </div>
                    </div>
                    <div class="text-end">
                        <x-schedule-status :status="$nextSchedule->status" />
                        <div class="mt-2">
                            <a href="{{ route('assessment-schedules.my.show', $nextSchedule) }}" class="btn btn-sm btn-primary">Lihat Detail</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('assessment-schedules.my.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="status" class="form-label small fw-semibold">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <button class="btn btn-primary w-100">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3">
        @forelse ($schedules as $schedule)
            <div class="col-12 col-lg-6">
                <div class="card sim-card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2">
                        <span class="font-monospace small">{{ $schedule->displayNumber() }}</span>
                        <x-schedule-status :status="$schedule->status" />
                    </div>
                    <div class="card-body">
                        <h6 class="mb-2">{{ $schedule->displayTitle() }}</h6>
                        <div class="small text-muted mb-2">{{ $schedule->scheme?->name ?? $schedule->scheme_name_snapshot ?? '-' }}</div>
                        <div class="row g-2 small">
                            <div class="col-12"><i class="bi bi-calendar3 me-1"></i> {{ $schedule->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                            <div class="col-12"><i class="bi bi-clock me-1"></i> {{ substr((string) $schedule->start_time, 0, 5) }} - {{ substr((string) $schedule->end_time, 0, 5) }}</div>
                            <div class="col-12"><i class="bi bi-geo-alt me-1"></i> {{ $schedule->tuk?->name ?? $schedule->tuk_name_snapshot ?? '-' }}</div>
                            <div class="col-12"><i class="bi bi-building me-1"></i> {{ $schedule->location_name ?: '-' }}{{ $schedule->room_name ? ' / '.$schedule->room_name : '' }}</div>
                        </div>
                    </div>
                    <div class="card-footer bg-white text-end">
                        <a href="{{ route('assessment-schedules.my.show', $schedule) }}" class="btn btn-sm btn-outline-primary">Detail Jadwal</a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card sim-card">
                    <div class="card-body text-center text-muted py-5">
                        <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                        Belum ada jadwal asesmen yang tersedia untuk Anda.
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    @if ($schedules->hasPages())
        <div class="mt-3">{{ $schedules->links() }}</div>
    @endif
@endsection
