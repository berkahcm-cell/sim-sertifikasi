@extends('layouts.app')

@section('title', 'Riwayat Ekspor Laporan')

@section('page-header')
    <x-page-header title="Riwayat Ekspor Laporan" subtitle="Metadata audit ekspor laporan tanpa data pribadi asesi. Hanya dapat diakses Superadmin, Admin LSP, dan Direktur.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Laporan', 'url' => route('admin.reports.dashboard')],
                ['label' => 'Riwayat Ekspor'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.reports.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard Laporan
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-info small" role="alert">
        <i class="bi bi-shield-lock-fill me-1"></i>
        {{ config('sim_serti.reports.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO') }}.
        Riwayat ini mencatat siapa, kapan, laporan apa, format, periode, jumlah baris, dan kolom yang diekspor;
        kata kunci pencarian dan isi data tidak disimpan di metadata audit ekspor.
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold"><i class="bi bi-clock-history me-1"></i> Daftar Ekspor</span>
            <span class="text-muted small">Total {{ number_format($logs->total(), 0, ',', '.') }} catatan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Pengguna</th>
                        <th scope="col">Laporan</th>
                        <th scope="col">Format</th>
                        <th scope="col">Periode</th>
                        <th scope="col" class="text-end">Baris</th>
                        <th scope="col">Terpotong</th>
                        <th scope="col">Kolom</th>
                        <th scope="col">Filter</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="text-nowrap">{{ $log['created_at_label'] }}</td>
                            <td>{{ $log['actor_name'] }}</td>
                            <td>
                                <div class="fw-semibold">{{ $log['report_title'] }}</div>
                                <div class="text-muted">{{ $log['report_slug'] }}</div>
                            </td>
                            <td><span class="badge text-bg-primary">{{ $log['format'] ?: '-' }}</span></td>
                            <td class="text-nowrap">{{ $log['from'] }} s.d. {{ $log['to'] }}</td>
                            <td class="text-end">{{ number_format($log['row_count'], 0, ',', '.') }}</td>
                            <td>
                                @if ($log['truncated'])
                                    <span class="badge text-bg-warning">Ya</span>
                                @else
                                    <span class="badge text-bg-light border">Tidak</span>
                                @endif
                            </td>
                            <td>
                                @if ($log['columns'] !== [])
                                    <span title="{{ implode(', ', $log['columns']) }}">{{ count($log['columns']) }} kolom</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @if ($log['scheme_id'])
                                        <span class="badge text-bg-light border">Skema #{{ $log['scheme_id'] }}</span>
                                    @endif
                                    @if ($log['mitra_id'])
                                        <span class="badge text-bg-light border">Mitra #{{ $log['mitra_id'] }}</span>
                                    @endif
                                    @if ($log['tuk_id'])
                                        <span class="badge text-bg-light border">TUK #{{ $log['tuk_id'] }}</span>
                                    @endif
                                    @if ($log['assessor_id'])
                                        <span class="badge text-bg-light border">Asesor #{{ $log['assessor_id'] }}</span>
                                    @endif
                                    @if ($log['status'])
                                        <span class="badge text-bg-light border">Status: {{ $log['status'] }}</span>
                                    @endif
                                    @if ($log['search_applied'])
                                        <span class="badge text-bg-light border">Pencarian aktif</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Belum ada riwayat ekspor laporan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="card-footer bg-body">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
