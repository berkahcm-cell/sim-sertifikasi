@extends('layouts.app')

@section('title', 'Jadwal Asesmen')

@section('page-header')
    <x-page-header title="Jadwal Asesmen" subtitle="Kelola penjadwalan asesmen, peserta, kapasitas, dan benturan jadwal.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Jadwal Asesmen'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessment-schedules.calendar') }}" class="btn btn-outline-primary">
                <i class="bi bi-calendar3 me-1"></i> Kalender
            </a>
            @can('create', \App\Modules\Scheduling\Models\AssessmentSchedule::class)
                <a href="{{ route('assessment-schedules.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Buat Jadwal
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="row g-3 mb-3">
        @php
            $cards = [
                ['label' => 'Total Jadwal', 'value' => $stats['total'], 'icon' => 'bi-calendar3', 'color' => 'primary'],
                ['label' => 'Draf', 'value' => $stats['draft'], 'icon' => 'bi-pencil-square', 'color' => 'secondary'],
                ['label' => 'Dibuka', 'value' => $stats['open'], 'icon' => 'bi-unlock', 'color' => 'info'],
                ['label' => 'Terkonfirmasi', 'value' => $stats['confirmed'], 'icon' => 'bi-check2-circle', 'color' => 'primary'],
                ['label' => 'Berlangsung', 'value' => $stats['in_progress'], 'icon' => 'bi-play-circle', 'color' => 'warning'],
                ['label' => 'Selesai', 'value' => $stats['completed'], 'icon' => 'bi-check2-all', 'color' => 'success'],
                ['label' => 'Dibatalkan', 'value' => $stats['cancelled'], 'icon' => 'bi-x-octagon', 'color' => 'danger'],
                ['label' => 'Peserta Terjadwal', 'value' => $stats['participants'], 'icon' => 'bi-people', 'color' => 'dark'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="col-6 col-md-3">
                <div class="card sim-card h-100">
                    <div class="card-body d-flex align-items-center gap-3 py-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-{{ $card['color'] }}-subtle text-{{ $card['color'] }}" style="width: 2.5rem; height: 2.5rem;">
                            <i class="bi {{ $card['icon'] }}"></i>
                        </span>
                        <div>
                            <div class="fs-4 fw-bold lh-1">{{ number_format($card['value'], 0, ',', '.') }}</div>
                            <div class="small text-muted">{{ $card['label'] }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('assessment-schedules.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-3">
                    <label for="search" class="form-label small fw-semibold">Cari</label>
                    <input type="search" class="form-control" id="search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="Nomor jadwal, judul, skema, TUK">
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
                    <label for="scheme_id" class="form-label small fw-semibold">Skema</label>
                    <select class="form-select" id="scheme_id" name="scheme_id">
                        <option value="">Semua skema</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}" @selected((string) ($filters['scheme_id'] ?? '') === (string) $scheme->id)>{{ $scheme->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="mitra_id" class="form-label small fw-semibold">Mitra</label>
                    <select class="form-select" id="mitra_id" name="mitra_id">
                        <option value="">Semua mitra</option>
                        @foreach ($mitras as $mitra)
                            <option value="{{ $mitra->id }}" @selected((string) ($filters['mitra_id'] ?? '') === (string) $mitra->id)>{{ $mitra->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="tuk_id" class="form-label small fw-semibold">TUK</label>
                    <select class="form-select" id="tuk_id" name="tuk_id">
                        <option value="">Semua TUK</option>
                        @foreach ($tuks as $tuk)
                            <option value="{{ $tuk->id }}" @selected((string) ($filters['tuk_id'] ?? '') === (string) $tuk->id)>{{ $tuk->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="date_from" class="form-label small fw-semibold">Dari Tanggal</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-6 col-lg-2">
                    <label for="date_to" class="form-label small fw-semibold">Sampai Tanggal</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-12 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('assessment-schedules.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                    @can('assessment-schedule.export')
                        <a href="{{ route('assessment-schedules.export', request()->query()) }}" class="btn btn-outline-success" title="Ekspor CSV">
                            <i class="bi bi-download"></i>
                        </a>
                    @endcan
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Jadwal Asesmen</span>
            <span class="badge text-bg-light fw-normal">{{ $schedules->total() }} jadwal</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <x-sort-header label="Nomor" column="schedule_number" />
                        <x-sort-header label="Judul" column="title" />
                        <th>Skema</th>
                        <th>Mitra / TUK</th>
                        <x-sort-header label="Tanggal" column="assessment_date" />
                        <th>Waktu</th>
                        <x-sort-header label="Kapasitas" column="participant_count" />
                        <x-sort-header label="Status" column="status" />
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($schedules as $schedule)
                        <tr>
                            <td class="font-monospace small">{{ $schedule->displayNumber() }}</td>
                            <td>
                                <div class="fw-semibold">{{ $schedule->displayTitle() }}</div>
                                <div class="small text-muted">{{ $schedule->location_name ?: '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $schedule->scheme?->name ?? $schedule->scheme_name_snapshot ?? '-' }}</div>
                                <div class="text-muted">{{ $schedule->schemeVersion?->version ?? $schedule->scheme_version_snapshot ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $schedule->mitra?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $schedule->tuk?->name ?? $schedule->tuk_name_snapshot ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $schedule->assessment_date?->format('d-m-Y') ?? '-' }}</td>
                            <td class="small">{{ substr((string) $schedule->start_time, 0, 5) }} - {{ substr((string) $schedule->end_time, 0, 5) }}</td>
                            <td class="small">
                                <span class="fw-semibold">{{ $schedule->participant_count }}</span>
                                <span class="text-muted">/ {{ $schedule->participant_capacity }}</span>
                                <div class="progress mt-1" style="height: 4px;">
                                    <div class="progress-bar" style="width: {{ $schedule->participant_capacity > 0 ? min(100, ($schedule->participant_count / $schedule->participant_capacity) * 100) : 0 }}%"></div>
                                </div>
                            </td>
                            <td><x-schedule-status :status="$schedule->status" /></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('assessment-schedules.show', $schedule) }}" class="btn btn-sm btn-outline-secondary" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @can('manageParticipants', $schedule)
                                    <a href="{{ route('assessment-schedules.participants.index', $schedule) }}" class="btn btn-sm btn-outline-primary" title="Peserta">
                                        <i class="bi bi-people"></i>
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                                Tidak ada jadwal asesmen yang sesuai filter atau kewenangan Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($schedules->hasPages())
            <div class="card-footer bg-white">{{ $schedules->links() }}</div>
        @endif
    </div>
@endsection
