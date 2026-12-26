@extends('layouts.app')

@section('title', 'Dokumen Persiapan Asesmen')

@section('page-header')
    <x-page-header title="Dokumen Persiapan Asesmen" subtitle="Dokumen persiapan internal per jadwal: kelengkapan pendaftaran, APL-01/APL-02, unit kompetensi, dan kesiapan pelaksanaan asesmen.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Dokumen Persiapan Asesmen'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.preparation.index') }}" class="row g-2 align-items-end">
                @include('certification-administration.partials.schedule-filters', ['filters' => $filters, 'options' => $options, 'showStatus' => true])
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.assessment-admin.preparation.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    @php $canPrint = auth()->user()?->can('assessment-admin.preparation-documents.print') ?? false; @endphp
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-journal-text me-1"></i> Jadwal dan Dokumen Persiapan</span>
            <span class="badge text-bg-light border">Total {{ $schedules->total() }} jadwal</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nomor Jadwal</th>
                        <th>Judul</th>
                        <th>Tanggal</th>
                        <th>Skema</th>
                        <th>TUK</th>
                        <th>Mitra</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($schedules as $schedule)
                        <tr>
                            <td class="small fw-semibold">{{ $schedule->schedule_number ?: '#'.$schedule->id }}</td>
                            <td class="small">{{ $schedule->title ?: $schedule->displayTitle() }}</td>
                            <td class="small">{{ $schedule->assessment_date?->format('d-m-Y') ?? '-' }}</td>
                            <td class="small">{{ $schedule->scheme?->name ?? $schedule->scheme_name_snapshot ?? '-' }}</td>
                            <td class="small">{{ $schedule->tuk?->name ?? $schedule->tuk_name_snapshot ?? '-' }}</td>
                            <td class="small">{{ $schedule->mitra?->name ?? '-' }}</td>
                            <td class="small">
                                @if ($schedule->status)
                                    <span class="badge text-bg-{{ $schedule->status->badgeClass() }}">{{ $schedule->status->label() }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="small">
                                <div class="d-flex flex-wrap gap-1">
                                    @if (auth()->user()?->can('assessment-admin.preparation-documents.view'))
                                        <a href="{{ route('admin.assessment-admin.preparation.show', $schedule->id) }}" class="btn btn-outline-primary btn-sm">Lihat</a>
                                    @endif
                                    @if ($canPrint)
                                        <a href="{{ route('admin.assessment-admin.preparation.print', $schedule->id) }}" class="btn btn-outline-secondary btn-sm">Cetak</a>
                                        <a href="{{ route('admin.assessment-admin.preparation.pdf', $schedule->id) }}" class="btn btn-outline-danger btn-sm">PDF</a>
<a href="{{ route('admin.assessment-admin.preparation.docx', $schedule->id) }}" class="btn btn-outline-primary btn-sm">DOCX</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada jadwal dalam lingkup dan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($schedules->hasPages())
            <div class="card-footer bg-white">{{ $schedules->links() }}</div>
        @endif
    </div>
@endsection
