@extends('layouts.app')

@section('title', 'Pratinjau Import Unit Kompetensi')

@section('page-header')
    <x-page-header title="Pratinjau Import" subtitle="Tinjau hasil validasi sebelum menyimpan data secara permanen.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Unit Kompetensi', 'url' => route('competency-units.index')],
                ['label' => 'Import', 'url' => route('competency-units.import')],
                ['label' => 'Pratinjau'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="row g-3 mb-3">
        @php
            $stats = [
                ['label' => 'Baris Data', 'value' => $payload['row_count'], 'class' => 'primary'],
                ['label' => 'Skema Baru', 'value' => $payload['scheme_count'] ?? 0, 'class' => 'info'],
                ['label' => 'Unit', 'value' => $payload['unit_count'], 'class' => 'info'],
                ['label' => 'Elemen', 'value' => $payload['element_count'], 'class' => 'info'],
                ['label' => 'KUK', 'value' => $payload['criteria_count'], 'class' => 'success'],
                ['label' => 'Baris Bermasalah', 'value' => $payload['error_count'], 'class' => $payload['error_count'] > 0 ? 'danger' : 'success'],
            ];
        @endphp
        @foreach ($stats as $stat)
            <div class="col-6 col-xl">
                <div class="card sim-card h-100"><div class="card-body py-3">
                    <div class="text-muted small">{{ $stat['label'] }}</div>
                    <div class="fs-4 fw-bold text-{{ $stat['class'] }}">{{ $stat['value'] }}</div>
                </div></div>
            </div>
        @endforeach
    </div>

    @if ($payload['valid'])
        <div class="alert alert-success">
            <i class="bi bi-check-circle me-1"></i>
            Seluruh baris valid. Periksa kembali pratinjau, lalu konfirmasi untuk menyimpan.
        </div>
    @else
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-1"></i>
            Terdapat {{ $payload['error_count'] }} baris bermasalah. Import tidak dapat dikonfirmasi sampai semua kesalahan diperbaiki.
            Perbaiki berkas lalu unggah ulang.
        </div>
    @endif

    <div class="card sim-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Pratinjau Baris</span>
            <span class="small text-muted">{{ $payload['file_name'] }}</span>
        </div>
        <div class="table-responsive" style="max-height: 32rem;">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light sticky-top">
                    <tr>
                        <th>Baris</th>
                        <th>Skema</th>
                        <th>Unit</th>
                        <th>Elemen</th>
                        <th>KUK</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payload['rows'] as $row)
                        <tr class="{{ $row['errors'] !== [] ? 'table-danger' : '' }}">
                            <td class="small text-muted">{{ $row['line'] }}</td>
                            <td class="small font-monospace">{{ $row['scheme_code'] }}
                                @if ($row['scheme_is_new'] ?? false)
                                    <div class="text-success">{{ $row['scheme_name'] }} (skema baru, draft)</div>
                                @elseif ($row['scheme_id'])
                                    <div class="text-muted">ID {{ $row['scheme_id'] }}</div>
                                @else
                                    <div class="text-danger">tidak ditemukan</div>
                                @endif
                            </td>
                            <td class="small">
                                <span class="font-monospace">{{ $row['unit_code'] }}</span>
                                <div class="text-muted">{{ $row['unit_title'] }}</div>
                            </td>
                            <td class="small">
                                <span class="font-monospace">{{ $row['element_code'] }}</span>
                                <div class="text-muted">{{ $row['element_title'] }}</div>
                            </td>
                            <td class="small">
                                <span class="font-monospace">{{ $row['criteria_code'] }}</span>
                                <div class="text-muted">{{ $row['criteria_description'] }}</div>
                            </td>
                            <td class="small">{{ ucfirst($row['unit_status']) }}</td>
                            <td class="small">
                                @if ($row['errors'] === [])
                                    <span class="text-success"><i class="bi bi-check2"></i> Valid</span>
                                @else
                                    <ul class="mb-0 ps-3">
                                        @foreach ($row['errors'] as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 justify-content-end">
        <form method="POST" action="{{ route('competency-units.import.cancel') }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary">Batalkan</button>
        </form>
        <form method="POST" action="{{ route('competency-units.import.confirm') }}">
            @csrf
            <button type="submit" class="btn btn-primary" @disabled(! $payload['valid'])>
                <i class="bi bi-save me-1"></i> Konfirmasi Simpan
            </button>
        </form>
    </div>
@endsection
