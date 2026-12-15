@extends('layouts.app')

@section('title', 'Tugaskan Asesor')

@section('page-header')
    <x-page-header :title="'Tugaskan Asesor - '.$schedule->displayNumber()" subtitle="Pilih asesor berdasarkan kelayakan status, kewenangan skema, kualifikasi, dan benturan jadwal.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Penugasan Asesor', 'url' => route('assessor-assignments.index')],
                ['label' => $schedule->displayNumber(), 'url' => route('assessor-assignments.show', $schedule)],
                ['label' => 'Tugaskan Asesor'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessor-assignments.show', $schedule) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1">Penugasan belum dapat dikirim:</div>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card sim-card mb-3">
        <div class="card-body">
            <div class="row g-3 small">
                <div class="col-md-3">
                    <div class="text-muted">Jadwal</div>
                    <div class="fw-semibold font-monospace">{{ $schedule->displayNumber() }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Skema</div>
                    <div class="fw-semibold">{{ $schedule->scheme?->name ?? '-' }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Tanggal / Waktu</div>
                    <div class="fw-semibold">{{ $schedule->assessment_date?->format('d-m-Y') }} &middot; {{ substr((string) $schedule->start_time, 0, 5) }}-{{ substr((string) $schedule->end_time, 0, 5) }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted">Kebutuhan</div>
                    <div class="fw-semibold">Min. {{ $readiness['minimum_assessor_count'] }} asesor{{ $readiness['required_lead_assessor'] ? ' + asesor utama' : '' }}</div>
                    <div class="text-muted">{{ $readiness['active_count'] }} aktif / {{ $readiness['ready_count'] }} siap</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('assessor-assignments.create', $schedule) }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label for="role" class="form-label small fw-semibold">Peran yang Dievaluasi</label>
                    <select class="form-select" id="role" name="role">
                        @foreach ($roles as $value => $label)
                            <option value="{{ $value }}" @selected($role->value === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-5">
                    <label for="search" class="form-label small fw-semibold">Cari Asesor</label>
                    <input type="search" class="form-control" id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama atau nomor registrasi">
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-arrow-repeat me-1"></i> Perbarui Kelayakan</button>
                    <a href="{{ route('assessor-assignments.create', $schedule) }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
            <div class="small text-muted mt-2">
                Kelayakan dihitung ulang di backend saat penawaran dikirim. Asesor dengan status <strong>Perlu Pemeriksaan Manual</strong> tetap ditampilkan beserta alasannya.
            </div>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Kandidat Asesor</span>
            <span class="badge text-bg-light fw-normal">{{ $candidates->count() }} asesor</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th>Asesor</th>
                        <th>Status</th>
                        <th>Kualifikasi</th>
                        <th>Kewenangan Skema</th>
                        <th>Kelayakan ({{ $role->label() }})</th>
                        <th class="text-end">Penawaran</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($candidates as $candidate)
                        @php
                            $assessor = $candidate['assessor'];
                            $report = $candidate['report'];
                            $authority = $assessor->assessorSchemes->firstWhere('scheme_id', $schedule->scheme_id);
                            $activeQualifications = $assessor->qualifications->where('is_active', true);
                        @endphp
                        <tr>
                            <td class="small">
                                <div class="fw-semibold">{{ $assessor->displayName() }}</div>
                                <div class="text-muted font-monospace">{{ $assessor->registration_number }}</div>
                                <div class="text-muted">{{ $assessor->mitra?->name ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <span class="badge text-bg-{{ $assessor->status?->badgeClass() ?? 'secondary' }}">{{ $assessor->statusLabel() }}</span>
                                <div class="text-muted">{{ $assessor->user?->is_active ? 'Akun aktif' : 'Akun tidak aktif' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $activeQualifications->count() }} kualifikasi aktif</div>
                                @if ($activeQualifications->isNotEmpty())
                                    <div class="text-muted">{{ $activeQualifications->pluck('name')->take(2)->implode(', ') }}</div>
                                @endif
                            </td>
                            <td class="small">
                                @if ($authority && $authority->is_active)
                                    <span class="badge text-bg-success">Aktif</span>
                                    @if ($authority->expires_at)
                                        <div class="text-muted">s.d. {{ $authority->expires_at->format('d-m-Y') }}</div>
                                    @endif
                                @else
                                    <span class="badge text-bg-danger">Tidak ada</span>
                                @endif
                            </td>
                            <td class="small" style="min-width: 220px;">
                                <x-eligibility-badge :report="$report" />
                                @if ($report->reasons !== [])
                                    <ul class="mb-0 mt-1 ps-3 text-muted">
                                        @foreach ($report->reasons as $reason)
                                            <li>{{ $reason }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                            <td class="text-end" style="min-width: 260px;">
                                @if ($report->status === \App\Enums\AssessorEligibilityResult::Ineligible)
                                    <span class="badge text-bg-danger">Tidak dapat ditugaskan</span>
                                @else
                                    <form method="POST" action="{{ route('assessor-assignments.store', $schedule) }}" class="text-start">
                                        @csrf
                                        <input type="hidden" name="assessor_id" value="{{ $assessor->id }}">
                                        <input type="hidden" name="role" value="{{ $role->value }}">
                                        <input type="text" name="notes" class="form-control form-control-sm mb-1" placeholder="Catatan (opsional)">
                                        @if ($report->status === \App\Enums\AssessorEligibilityResult::NeedsReview)
                                            <div class="form-check mb-1">
                                                <input class="form-check-input" type="checkbox" name="acknowledge_review" value="1" id="ack-{{ $assessor->id }}" required>
                                                <label class="form-check-label small" for="ack-{{ $assessor->id }}">Saya sudah memeriksa alasan manual</label>
                                            </div>
                                        @endif
                                        <button class="btn btn-sm btn-primary w-100"><i class="bi bi-send me-1"></i> Kirim Penawaran</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="bi bi-person-x fs-2 d-block mb-2"></i>
                                Tidak ada asesor aktif yang sesuai pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
