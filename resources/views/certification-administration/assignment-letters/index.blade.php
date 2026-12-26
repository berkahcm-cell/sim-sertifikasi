@extends('layouts.app')

@section('title', 'Surat Tugas Asesor')

@section('page-header')
    <x-page-header title="Surat Tugas Asesor" subtitle="Surat tugas internal hanya untuk penugasan asesor berstatus valid (diterima, dikonfirmasi, selesai). Asesor hanya melihat penugasan miliknya.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Surat Tugas Asesor'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.assignment-letters.index') }}" class="row g-2 align-items-end">
                @include('certification-administration.partials.schedule-filters', ['filters' => $filters, 'options' => $options, 'showStatus' => true])
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.assessment-admin.assignment-letters.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    @php
        $canPrint = auth()->user()?->can('assessment-admin.assignment-letter.print') ?? false;
    @endphp
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-envelope-paper me-1"></i> Daftar Penugasan Valid</span>
            <span class="badge text-bg-light border">Total {{ $assignments->total() }} penugasan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nomor Penugasan</th>
                        <th>Asesor</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th>Jadwal</th>
                        <th>Skema / TUK / Mitra</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        @php
                            $assessorName = $assignment->assessor?->user?->name ?? $assignment->assessor?->name ?? '-';
                            $schedule = $assignment->schedule;
                        @endphp
                        <tr>
                            <td class="small fw-semibold">{{ $assignment->assignment_number ?: '#'.$assignment->id }}</td>
                            <td class="small">
                                <div>{{ $assessorName }}</div>
                                <div class="text-muted">{{ $assignment->assessor?->registration_number ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $assignment->roleLabel() }}</td>
                            <td class="small">{{ $assignment->status?->label() ?? '-' }}</td>
                            <td class="small">
                                <div>{{ $schedule?->schedule_number ?? '-' }} &middot; {{ $schedule?->title ?? '-' }}</div>
                                <div class="text-muted">{{ $schedule?->assessment_date?->format('d-m-Y') ?? '-' }} ({{ $schedule?->start_time ?: '-' }} s.d. {{ $schedule?->end_time ?: '-' }})</div>
                            </td>
                            <td class="small">
                                <div>{{ $schedule?->scheme?->name ?? $schedule?->scheme_name_snapshot ?? '-' }}</div>
                                <div class="text-muted">{{ $schedule?->tuk?->name ?? $schedule?->tuk_name_snapshot ?? '-' }} &middot; {{ $schedule?->mitra?->name ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div class="d-flex flex-wrap gap-1">
                                    @if (auth()->user()?->can('assessment-admin.assignment-letter.view'))
                                        <a href="{{ route('admin.assessment-admin.assignment-letters.show', $assignment->id) }}" class="btn btn-outline-primary btn-sm">Lihat</a>
                                    @endif
                                    @if ($canPrint)
                                        <a href="{{ route('admin.assessment-admin.assignment-letters.print', $assignment->id) }}" class="btn btn-outline-secondary btn-sm">Cetak</a>
                                        <a href="{{ route('admin.assessment-admin.assignment-letters.pdf', $assignment->id) }}" class="btn btn-outline-danger btn-sm">PDF</a>
<a href="{{ route('admin.assessment-admin.assignment-letters.docx', $assignment->id) }}" class="btn btn-outline-primary btn-sm">DOCX</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada penugasan asesor valid dalam lingkup dan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($assignments->hasPages())
            <div class="card-footer bg-white">{{ $assignments->links() }}</div>
        @endif
    </div>
@endsection
