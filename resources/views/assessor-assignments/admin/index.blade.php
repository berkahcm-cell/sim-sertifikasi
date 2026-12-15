@extends('layouts.app')

@section('title', 'Penugasan Asesor')

@section('page-header')
    <x-page-header title="Penugasan Asesor" subtitle="Kelola penawaran, konfirmasi, penggantian, dan pemantauan penugasan asesor.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Penugasan Asesor'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessor-assignments.schedules') }}" class="btn btn-outline-primary">
                <i class="bi bi-calendar-check me-1"></i> Jadwal Butuh Asesor
            </a>
            @can('assessor-assignment.manage-availability')
                <a href="{{ route('assessor-assignments.availability') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-calendar-x me-1"></i> Ketersediaan
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="row g-3 mb-3">
        @php
            $cards = [
                ['label' => 'Total Penugasan', 'value' => $stats['total'], 'icon' => 'bi-person-workspace', 'color' => 'primary'],
                ['label' => 'Menunggu Respons', 'value' => $stats['awaiting'], 'icon' => 'bi-hourglass-split', 'color' => 'info'],
                ['label' => 'Diterima', 'value' => $stats['accepted'], 'icon' => 'bi-hand-thumbs-up', 'color' => 'primary'],
                ['label' => 'Ditolak', 'value' => $stats['rejected'], 'icon' => 'bi-hand-thumbs-down', 'color' => 'danger'],
                ['label' => 'Dikonfirmasi', 'value' => $stats['confirmed'], 'icon' => 'bi-check2-circle', 'color' => 'success'],
                ['label' => 'Diganti', 'value' => $stats['replaced'], 'icon' => 'bi-arrow-repeat', 'color' => 'warning'],
                ['label' => 'Dibatalkan', 'value' => $stats['cancelled'], 'icon' => 'bi-x-octagon', 'color' => 'dark'],
                ['label' => 'Tanpa Asesor Utama', 'value' => $scheduleStats['missing_lead'], 'icon' => 'bi-person-exclamation', 'color' => 'danger'],
                ['label' => 'Belum Memenuhi Minimum', 'value' => $scheduleStats['under_minimum'], 'icon' => 'bi-people', 'color' => 'warning'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="col-6 col-md-4 col-xl-3">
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
            <form method="GET" action="{{ route('assessor-assignments.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-3">
                    <label for="search" class="form-label small fw-semibold">Cari</label>
                    <input type="search" class="form-control" id="search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="Nomor penugasan, jadwal, atau asesor">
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
                    <label for="assessor_id" class="form-label small fw-semibold">Asesor</label>
                    <select class="form-select" id="assessor_id" name="assessor_id">
                        <option value="">Semua asesor</option>
                        @foreach ($assessors as $assessor)
                            <option value="{{ $assessor->id }}" @selected((string) ($filters['assessor_id'] ?? '') === (string) $assessor->id)>{{ $assessor->name }}</option>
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
                    <a href="{{ route('assessor-assignments.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Penugasan</span>
            <span class="badge text-bg-light fw-normal">{{ $assignments->total() }} penugasan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th>Nomor Penugasan</th>
                        <th>Jadwal</th>
                        <th>Skema</th>
                        <th>Asesor</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th>Penawaran</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        <tr>
                            <td class="font-monospace small">{{ $assignment->displayNumber() }}</td>
                            <td class="small">
                                <div class="fw-semibold">{{ $assignment->schedule?->displayNumber() ?? '-' }}</div>
                                <div class="text-muted">{{ $assignment->schedule?->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $assignment->schedule?->scheme?->name ?? '-' }}</td>
                            <td class="small">
                                <div class="fw-semibold">{{ $assignment->assessor?->displayName() ?? '-' }}</div>
                                <div class="text-muted font-monospace">{{ $assignment->assessor?->registration_number ?? '-' }}</div>
                            </td>
                            <td><x-assignment-role :role="$assignment->role" /></td>
                            <td><x-assignment-status :status="$assignment->status" /></td>
                            <td class="small text-muted">{{ $assignment->assigned_at?->format('d-m-Y H:i') ?? '-' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('assessor-assignments.show', $assignment->assessment_schedule_id) }}" class="btn btn-sm btn-outline-secondary" title="Detail jadwal">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-person-x fs-2 d-block mb-2"></i>
                                Belum ada penugasan asesor yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($assignments->hasPages())
            <div class="card-footer bg-white">{{ $assignments->links() }}</div>
        @endif
    </div>
@endsection
