@extends('layouts.app')

@section('title', 'Jadwal yang Membutuhkan Asesor')

@section('page-header')
    <x-page-header title="Jadwal yang Membutuhkan Asesor" subtitle="Pantau jadwal aktif yang belum memiliki asesor utama atau belum memenuhi jumlah asesor minimum.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Penugasan Asesor', 'url' => route('assessor-assignments.index')],
                ['label' => 'Jadwal Butuh Asesor'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessor-assignments.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('assessor-assignments.schedules') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-3">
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
                <div class="col-12 col-lg-3 d-flex gap-3 align-items-center">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="missing_lead" name="missing_lead" value="1" @checked($filters['missing_lead'] ?? false)>
                        <label class="form-check-label small" for="missing_lead">Tanpa asesor utama</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="under_minimum" name="under_minimum" value="1" @checked($filters['under_minimum'] ?? false)>
                        <label class="form-check-label small" for="under_minimum">Di bawah minimum</label>
                    </div>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Filter</button>
                    <a href="{{ route('assessor-assignments.schedules') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Jadwal Aktif</span>
            <span class="badge text-bg-light fw-normal">{{ $schedules->total() }} jadwal</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th>Nomor Jadwal</th>
                        <th>Skema</th>
                        <th>Tanggal</th>
                        <th>TUK</th>
                        <th>Peserta</th>
                        <th>Asesor Aktif</th>
                        <th>Kesiapan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($schedules as $schedule)
                        @php($readiness = $schedule->readiness_snapshot)
                        <tr>
                            <td class="font-monospace small">{{ $schedule->displayNumber() }}</td>
                            <td class="small">{{ $schedule->scheme?->name ?? '-' }}</td>
                            <td class="small">
                                {{ $schedule->assessment_date?->format('d-m-Y') ?? '-' }}
                                <div class="text-muted">{{ substr((string) $schedule->start_time, 0, 5) }} - {{ substr((string) $schedule->end_time, 0, 5) }}</div>
                            </td>
                            <td class="small">{{ $schedule->tuk?->name ?? $schedule->tuk_name_snapshot ?? '-' }}</td>
                            <td class="small">{{ $schedule->participant_count }} / {{ $schedule->participant_capacity }}</td>
                            <td class="small">
                                <span class="fw-semibold">{{ $readiness['active_count'] }}</span>
                                <span class="text-muted">/ min {{ $readiness['minimum_assessor_count'] }}</span>
                                <div>
                                    @if ($readiness['lead_present'])
                                        <span class="badge text-bg-primary">Asesor utama ada</span>
                                    @else
                                        <span class="badge text-bg-danger">Belum ada asesor utama</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($readiness['is_ready'])
                                    <span class="badge text-bg-success">Siap</span>
                                @else
                                    <span class="badge text-bg-warning">Belum Siap</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('assessor-assignments.show', $schedule) }}" class="btn btn-sm btn-outline-secondary" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @can('assessor-assignment.create')
                                    <a href="{{ route('assessor-assignments.create', $schedule) }}" class="btn btn-sm btn-primary" title="Tugaskan asesor">
                                        <i class="bi bi-person-plus"></i>
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-calendar-check fs-2 d-block mb-2"></i>
                                Tidak ada jadwal aktif yang sesuai filter.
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
