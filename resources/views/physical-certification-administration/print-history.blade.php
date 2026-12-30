@extends('layouts.app')

@section('title', 'Riwayat Pencetakan')

@section('page-header')
    <x-page-header title="Riwayat Pencetakan" subtitle="Jejak pencetakan dan ekspor PDF dokumen fisik: pengguna, peran, TUK, kegiatan, jenis/nomor/versi dokumen, dan waktu.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => 'Riwayat Pencetakan'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.physical-admin.print-history.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold" for="doc-type">Jenis Dokumen</label>
                    <select id="doc-type" name="document_type" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($documentTypes as $value => $label)
                            <option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.physical-admin.print-history.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-clock-history me-1"></i> Log Pencetakan</span>
            <span class="badge text-bg-light border">Total {{ $logs->total() }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Waktu</th><th>Dokumen</th><th>Jenis</th><th>Nomor / Versi</th><th>Format / Tujuan</th><th>Pengguna</th><th>TUK</th><th>Kegiatan</th></tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="small">{{ $log->printed_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') ?? '-' }}</td>
                            <td class="small">
                                @if ($log->document)
                                    <a href="{{ route('admin.physical-admin.documents.show', $log->document->id) }}">{{ $log->document->title }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="small">{{ $documentTypes[$log->document_type] ?? ($log->document_type ?? '-') }}</td>
                            <td class="small">{{ $log->document_number ?: '-' }} / v{{ $log->version }}</td>
                            <td class="small">{{ $log->format }} / {{ $log->purpose }} ({{ $log->copies }}x)</td>
                            <td class="small">{{ $log->printer?->name ?? '-' }}<div class="text-muted">{{ $log->user_role ?? '-' }}</div></td>
                            <td class="small">{{ $log->tuk_id ?? '-' }}</td>
                            <td class="small">{{ $log->assessment_schedule_id ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada riwayat pencetakan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="card-footer bg-white">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
