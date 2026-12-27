@extends('layouts.app')

@section('title', 'Pratinjau Import Asesor')

@section('page-header')
    <x-page-header title="Pratinjau Import Asesor" subtitle="Tinjau hasil validasi sebelum mengonfirmasi impor asesor.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Asesor', 'url' => route('assessors.index')],
                ['label' => 'Import Asesor', 'url' => route('assessors.import.index')],
                ['label' => 'Pratinjau'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessors.import.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Total Baris</div>
                <div class="fs-3 fw-bold">{{ $summary['total_rows'] }}</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Baris Valid</div>
                <div class="fs-3 fw-bold text-success">{{ $summary['valid_rows'] }}</div>
                <div class="small text-muted">Baru: {{ $summary['create_rows'] ?? 0 }} · Update: {{ $summary['update_rows'] ?? 0 }}</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Baris Error/Duplikat</div>
                <div class="fs-3 fw-bold text-danger">{{ $summary['invalid_rows'] }}</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Berkas</div>
                <div class="small fw-semibold text-break">{{ $batch->original_name }}</div>
                <div class="small text-muted">Status: {{ $batch->status }} · Mode: {{ ($mode ?? $batch->mode) === 'update_limited' ? 'Update terbatas' : 'Tambah baru' }}</div>
            </div></div>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Pratinjau Baris (maksimal 100 baris pertama)</span>
            <span class="badge text-bg-light fw-normal">Token: {{ \Illuminate\Support\Str::limit($batch->token, 12) }}…</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Baris</th>
                        <th>Aksi</th>
                        <th>No. Identitas</th>
                        <th>Nama</th>
                        <th>NIK</th>
                        <th>Email</th>
                        <th>Skema</th>
                        <th>Status Diminta</th>
                        <th>Validasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="{{ $row['errors'] !== [] ? 'table-danger' : '' }}">
                            <td>{{ $row['line'] }}</td>
                            <td class="small">
                                @if (($row['action'] ?? 'create') === 'update')
                                    <span class="badge text-bg-info">Perbarui terbatas</span>
                                @else
                                    <span class="badge text-bg-light">Baru (nonaktif)</span>
                                @endif
                            </td>
                            <td class="small font-monospace">{{ $row['data']['registration_number'] ?: '-' }}</td>
                            <td>{{ $row['data']['name'] ?: '-' }}</td>
                            <td class="font-monospace small">
                                @if ($row['data']['national_id'])
                                    {{ str_repeat('*', max(strlen($row['data']['national_id']) - 4, 0)).substr($row['data']['national_id'], -4) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="small">{{ $row['data']['email'] ?: '-' }}</td>
                            <td class="small">
                                @forelse ($row['data']['schemes'] as $scheme)
                                    <span class="badge text-bg-light font-monospace">{{ $scheme['code'] }}</span>
                                @empty
                                    -
                                @endforelse
                            </td>
                            <td class="small">{{ $row['data']['requested_status'] ?? '-' }}</td>
                            <td class="small">
                                @if ($row['errors'] === [])
                                    <span class="badge text-bg-success">Valid</span>
                                @else
                                    <ul class="mb-0 ps-3">
                                        @foreach ($row['errors'] as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada baris data pada berkas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="small text-muted">
                Asesor baru selalu diimpor nonaktif. Data lama tidak ditimpa kecuali mode update terbatas.
            </div>
            <form method="POST" action="{{ route('assessors.import.confirm') }}"
                  onsubmit="return confirm('Konfirmasi impor {{ $summary['valid_rows'] }} baris valid?');">
                @csrf
                <input type="hidden" name="batch_token" value="{{ $batch->token }}">
                <button type="submit" class="btn btn-primary" @disabled($summary['valid_rows'] === 0)>
                    <i class="bi bi-check2-circle me-1"></i> Konfirmasi Import
                </button>
            </form>
        </div>
    </div>
@endsection
