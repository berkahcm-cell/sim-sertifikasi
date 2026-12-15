@extends('layouts.app')

@section('title', 'Penugasan Saya')

@section('page-header')
    <x-page-header title="Penugasan Saya" subtitle="Lihat penawaran penugasan asesor dan berikan respons. Anda hanya dapat mengubah respons penugasan milik sendiri.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Penugasan Saya'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('assessor-assignments.my.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label for="status" class="form-label small fw-semibold">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <div class="form-check mt-4">
                        <input class="form-check-input" type="checkbox" id="upcoming" name="upcoming" value="1" @checked($filters['upcoming'] ?? false)>
                        <label class="form-check-label small" for="upcoming">Hanya jadwal mendatang</label>
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <button class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3">
        @forelse ($assignments as $assignment)
            <div class="col-12 col-lg-6">
                <div class="card sim-card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center gap-2">
                        <span class="font-monospace small">{{ $assignment->displayNumber() }}</span>
                        <x-assignment-status :status="$assignment->status" />
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <h6 class="mb-1">{{ $assignment->schedule?->displayTitle() ?? '-' }}</h6>
                                <div class="small text-muted">{{ $assignment->schedule?->scheme?->name ?? '-' }}</div>
                            </div>
                            <x-assignment-role :role="$assignment->role" />
                        </div>
                        <div class="row g-2 small mt-2">
                            <div class="col-12"><i class="bi bi-hash me-1"></i> Jadwal {{ $assignment->schedule?->displayNumber() ?? '-' }}</div>
                            <div class="col-12"><i class="bi bi-calendar3 me-1"></i> {{ $assignment->schedule?->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                            <div class="col-12"><i class="bi bi-clock me-1"></i> {{ substr((string) $assignment->schedule?->start_time, 0, 5) }} - {{ substr((string) $assignment->schedule?->end_time, 0, 5) }}</div>
                            <div class="col-12"><i class="bi bi-geo-alt me-1"></i> {{ $assignment->schedule?->tuk?->name ?? $assignment->schedule?->tuk_name_snapshot ?? '-' }}</div>
                            <div class="col-12"><i class="bi bi-people me-1"></i> {{ $assignment->schedule?->participant_count ?? 0 }} peserta</div>
                        </div>
                        @if ($assignment->status === \App\Enums\AssessorAssignmentStatus::Rejected && $assignment->rejection_reason)
                            <div class="alert alert-danger small mt-2 mb-0">Alasan penolakan: {{ $assignment->rejection_reason }}</div>
                        @endif
                        @if ($assignment->status === \App\Enums\AssessorAssignmentStatus::Replaced && $assignment->replacement_reason)
                            <div class="alert alert-warning small mt-2 mb-0">Alasan penggantian: {{ $assignment->replacement_reason }}</div>
                        @endif
                    </div>
                    <div class="card-footer bg-white text-end">
                        <a href="{{ route('assessor-assignments.my.show', $assignment) }}" class="btn btn-sm btn-outline-primary">Detail & Respons</a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card sim-card">
                    <div class="card-body text-center text-muted py-5">
                        <i class="bi bi-person-workspace fs-2 d-block mb-2"></i>
                        Belum ada penugasan asesor untuk Anda.
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    @if ($assignments->hasPages())
        <div class="mt-3">{{ $assignments->links() }}</div>
    @endif
@endsection
