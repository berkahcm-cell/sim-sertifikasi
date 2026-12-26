@extends('layouts.app')

@section('title', 'Rekomendasi Asesor')

@section('page-header')
    <x-page-header title="Rekomendasi Asesor" subtitle="Rekomendasi resmi asesor hanya tersedia dari hasil asesmen yang telah diajukan resmi (submitted) dan tidak dapat diubah oleh Admin TUK.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Rekomendasi Asesor'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.results.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clipboard-data me-1"></i> Hasil Asesmen</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-info small" role="alert">
        <i class="bi bi-info-circle me-1"></i>
        Hanya hasil asesmen berstatus telah diajukan resmi yang dapat dicetak sebagai rekomendasi asesor. Rekomendasi bukan keputusan sertifikasi final.
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.recommendations.index') }}" class="row g-2 align-items-end">
                @include('certification-administration.partials.schedule-filters', ['filters' => $filters, 'options' => $options, 'showStatus' => true])
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.assessment-admin.recommendations.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    @php $canPrint = auth()->user()?->can('assessment-admin.recommendations.print') ?? false; @endphp
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-chat-square-quote me-1"></i> Hasil Terajukan Resmi</span>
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
                        <th>Diajukan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($results as $result)
                        @php
                            $execution = $result->execution;
                            $schedule = $execution?->schedule;
                            $registration = $result->registration;
                            $applicant = $registration?->applicant ?? $execution?->applicant;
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
                                <div>{{ $schedule?->schedule_number ?? '-' }} &middot; {{ $schedule?->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                                <div class="text-muted">{{ $schedule?->tuk?->name ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $result->leadAssessor?->user?->name ?? $result->leadAssessor?->name ?? '-' }}</td>
                            <td class="small">
                                @if ($result->result_status)
                                    <span class="badge text-bg-info">{{ $result->result_status->label() }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="small">{{ $result->assessor_recommendation?->label() ?? '-' }}</td>
                            <td class="small">{{ $result->submitted_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</td>
                            <td class="small">
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="{{ route('admin.assessment-admin.recommendations.show', $result->id) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                                    @if ($canPrint)
                                        <a href="{{ route('admin.assessment-admin.recommendations.print', $result->id) }}" class="btn btn-outline-secondary btn-sm">Cetak</a>
                                        <a href="{{ route('admin.assessment-admin.recommendations.pdf', $result->id) }}" class="btn btn-outline-danger btn-sm">PDF</a>
<a href="{{ route('admin.assessment-admin.recommendations.docx', $result->id) }}" class="btn btn-outline-primary btn-sm">DOCX</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Belum ada rekomendasi dari hasil asesmen terajukan resmi dalam lingkup dan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($results->hasPages())
            <div class="card-footer bg-white">{{ $results->links() }}</div>
        @endif
    </div>
@endsection
