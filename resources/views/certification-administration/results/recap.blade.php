@extends('layouts.app')

@section('title', 'Rekap Hasil Asesmen')

@section('page-header')
    <x-page-header title="Rekapitulasi Hasil Asesmen" subtitle="Rekap hasil asesmen resmi per jadwal, TUK, dan skema. Nilai K/BK pendaftaran mandiri APL-02 tidak pernah dicampur ke rekap ini.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Hasil Asesmen', 'url' => route('admin.assessment-admin.results.index')],
                ['label' => 'Rekap Hasil'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.results.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Daftar Hasil</a>
            @if (auth()->user()?->can('assessment-admin.results.print'))
                <a href="{{ route('admin.assessment-admin.results.recap-print', request()->query()) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer me-1"></i> Cetak Rekap</a>
                <a href="{{ route('admin.assessment-admin.results.recap-pdf', request()->query()) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i> PDF Rekap</a>
        <a href="{{ route('admin.assessment-admin.results.recap-docx', request()->query()) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-file-earmark-word me-1"></i> DOCX Rekap</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.results.recap') }}" class="row g-2 align-items-end">
                @include('certification-administration.partials.schedule-filters', ['filters' => $filters, 'options' => $options, 'showStatus' => true])
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="recap-schedule">ID Jadwal</label>
                    <input id="recap-schedule" type="number" min="1" name="schedule_id" class="form-control" value="{{ $filters['schedule_id'] ?? '' }}" placeholder="Opsional">
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.assessment-admin.results.recap') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="alert alert-secondary small" role="alert">
        <i class="bi bi-shield-check me-1"></i>
        Rekap hanya membaca hasil asesmen resmi dari pelaksanaan asesmen (bukan penilaian mandiri APL-02). Hasil bersifat internal LSP Komsindo.
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-bar-chart-steps me-1"></i> Rekap per Jadwal, TUK, dan Skema</span>
            <span class="badge text-bg-light border">Total {{ count($rows) }} hasil</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Nomor Hasil</th>
                        <th>Jadwal</th>
                        <th>Tanggal</th>
                        <th>TUK</th>
                        <th>Skema</th>
                        <th>Asesi</th>
                        <th>Pendaftaran</th>
                        <th>Hasil</th>
                        <th>Status</th>
                        <th>Asesor</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td class="small">{{ $loop->iteration }}</td>
                            <td class="small fw-semibold">{{ $row['result_number'] }}</td>
                            <td class="small">{{ $row['schedule'] }}</td>
                            <td class="small">{{ $row['date'] }}</td>
                            <td class="small">{{ $row['tuk'] }}</td>
                            <td class="small">{{ $row['scheme'] }} (v{{ $row['version'] }})</td>
                            <td class="small">{{ $row['applicant'] }}</td>
                            <td class="small">{{ $row['registration'] }}</td>
                            <td class="small">{{ $row['result'] }}</td>
                            <td class="small">{{ $row['status'] }}</td>
                            <td class="small">{{ $row['assessor'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-muted py-4">Belum ada hasil asesmen dalam lingkup dan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
