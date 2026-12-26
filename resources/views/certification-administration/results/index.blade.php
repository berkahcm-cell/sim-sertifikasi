@extends('layouts.app')

@section('title', 'Hasil Asesmen')

@section('page-header')
    <x-page-header title="Hasil Asesmen" subtitle="Daftar laporan hasil asesmen resmi (K/BK per kriteria unjuk kerja) dari pelaksanaan Sprint 18. Nilai APL-02 tidak pernah dicampur ke hasil asesmen.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Hasil Asesmen'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.results.recap') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-bar-chart-steps me-1"></i> Rekap Hasil</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.results.index') }}" class="row g-2 align-items-end">
                @include('certification-administration.partials.schedule-filters', ['filters' => $filters, 'options' => $options, 'showStatus' => true])
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="result-status">Status Hasil</label>
                    <select id="result-status" name="result_status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($extra['result_status'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="result-schedule">ID Jadwal</label>
                    <input id="result-schedule" type="number" min="1" name="schedule_id" class="form-control" value="{{ $extra['schedule_id'] ?? '' }}" placeholder="Opsional">
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.assessment-admin.results.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    @php $canPrint = auth()->user()?->can('assessment-admin.results.print') ?? false; @endphp
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-clipboard-data me-1"></i> Laporan Hasil Asesmen</span>
            <span class="badge text-bg-light border">Total {{ $results->total() }} hasil</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nomor Hasil</th>
                        <th>Asesi / Pendaftaran</th>
                        <th>Skema</th>
                        <th>Jadwal / TUK</th>
                        <th>Asesor</th>
                        <th>Status</th>
                        <th>Rekomendasi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($results as $result)
                        @php
                            $execution = $result->execution;
                            $registration = $result->registration;
                            $applicant = $registration?->applicant ?? $execution?->applicant;
                            $status = $result->result_status;
                            $recommendation = $result->assessor_recommendation;
                        @endphp
                        <tr>
                            <td class="small fw-semibold">
                                {{ $result->result_number ?: '#'.$result->id }}
                                <div class="text-muted fw-normal">Versi {{ $result->version_number }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $applicant?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $registration?->registration_number ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $result->scheme?->name ?? '-' }}</div>
                                <div class="text-muted">Versi skema {{ $result->schemeVersion?->version ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $execution?->schedule?->schedule_number ?? '-' }} &middot; {{ $execution?->schedule?->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                                <div class="text-muted">{{ $execution?->schedule?->tuk?->name ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $result->leadAssessor?->user?->name ?? $result->leadAssessor?->name ?? '-' }}</td>
                            <td class="small">
                                @if ($status)
                                    <span class="badge text-bg-info">{{ $status->label() }}</span>
                                @else
                                    -
                                @endif
                                @if ($result->submitted_at)
                                    <div class="text-muted mt-1">Diajukan {{ $result->submitted_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}</div>
                                @endif
                            </td>
                            <td class="small">{{ $recommendation?->label() ?? '-' }}</td>
                            <td class="small">
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="{{ route('admin.assessment-admin.results.show', $result->id) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                                    @if ($canPrint)
                                        <a href="{{ route('admin.assessment-admin.results.print', $result->id) }}" class="btn btn-outline-secondary btn-sm">Cetak</a>
                                        <a href="{{ route('admin.assessment-admin.results.pdf', $result->id) }}" class="btn btn-outline-danger btn-sm">PDF</a>
<a href="{{ route('admin.assessment-admin.results.docx', $result->id) }}" class="btn btn-outline-primary btn-sm">DOCX</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada hasil asesmen dalam lingkup dan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($results->hasPages())
            <div class="card-footer bg-white">{{ $results->links() }}</div>
        @endif
    </div>
@endsection
