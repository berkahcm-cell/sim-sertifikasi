@extends('layouts.app')

@section('title', 'Dashboard Laporan')

@section('page-header')
    <x-page-header title="Dashboard Laporan dan Rekapitulasi" subtitle="Ringkasan laporan internal LSP Komsindo dihitung dari data PostgreSQL nyata sesuai periode, scope, dan kewenangan Anda.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Dashboard Laporan'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($can['export_history'])
                <a href="{{ route('admin.reports.exports.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-clock-history me-1"></i> Riwayat Ekspor
                </a>
            @endif
            <a href="{{ route('admin.reports.applicants.index', $filter->exportQuery()) }}" class="btn btn-primary">
                <i class="bi bi-file-earmark-bar-graph me-1"></i> Buka Laporan
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-info d-flex align-items-start gap-2" role="alert">
        <i class="bi bi-shield-lock-fill mt-1"></i>
        <div class="small">
            <div class="fw-semibold">{{ config('sim_serti.reports.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO') }}</div>
            <div>Dokumen internal LSP Komsindo, bukan dokumen resmi BNSP. Seluruh laporan bersifat baca-saja dan mengikuti lingkup akses pengguna.</div>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.reports.dashboard') }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="dash-date-from">Dari</label>
                    <input id="dash-date-from" type="date" name="date_from" class="form-control" value="{{ $filter->dateFromInput }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="dash-date-to">Sampai</label>
                    <input id="dash-date-to" type="date" name="date_to" class="form-control" value="{{ $filter->dateToInput }}">
                </div>
                <div class="col-6 col-md-1">
                    <label class="form-label small fw-semibold" for="dash-year">Tahun</label>
                    <input id="dash-year" type="number" name="year" class="form-control" min="2000" max="2100" value="{{ $filter->year }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="dash-month">Bulan</label>
                    <select id="dash-month" name="month" class="form-select">
                        <option value="">Semua</option>
                        @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $value => $label)
                            <option value="{{ $value }}" @selected($filter->month === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold" for="dash-scheme">Skema</label>
                    <select id="dash-scheme" name="scheme_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}" @selected($filter->schemeId === $scheme->id)>{{ $scheme->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold" for="dash-mitra">Mitra</label>
                    <select id="dash-mitra" name="mitra_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($mitras as $mitra)
                            <option value="{{ $mitra->id }}" @selected($filter->mitraId === $mitra->id)>{{ $mitra->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold" for="dash-tuk">TUK</label>
                    <select id="dash-tuk" name="tuk_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($tuks as $tuk)
                            <option value="{{ $tuk->id }}" @selected($filter->tukId === $tuk->id)>{{ $tuk->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($showAssessorFilter)
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold" for="dash-assessor">Asesor</label>
                        <select id="dash-assessor" name="assessor_id" class="form-select">
                            <option value="">Semua</option>
                            @foreach ($assessors as $assessor)
                                <option value="{{ $assessor->id }}" @selected($filter->assessorId === $assessor->id)>{{ $assessor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.reports.dashboard') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
                <div class="col-12 text-muted small mt-2">
                    Periode aktif: <strong>{{ $filter->periodLabel() }}</strong> ({{ $filter->rangeDays() }} hari, zona waktu {{ config('sim_serti.reports.timezone', 'Asia/Jakarta') }}).
                </div>
            </form>
        </div>
    </div>

    @if ($cards === [])
        <div class="alert alert-warning" role="alert">
            <i class="bi bi-info-circle me-1"></i> Belum ada laporan yang dapat ditampilkan untuk peran Anda.
        </div>
    @else
        <div class="row g-3">
            @foreach ($cards as $card)
                <div class="col-12 col-lg-6 col-xxl-4">
                    <div class="card sim-card h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-start gap-2 mb-2">
                                <div class="bg-primary-subtle text-primary rounded-3 p-2">
                                    <i class="bi {{ $card['icon'] }} fs-5"></i>
                                </div>
                                <div class="min-w-0">
                                    <h2 class="h6 fw-semibold mb-1">{{ $card['title'] }}</h2>
                                    <p class="text-muted small mb-0">{{ $card['description'] }}</p>
                                </div>
                            </div>

                            <div class="row g-2 mb-3">
                                @foreach ($card['stats'] as $stat)
                                    <div class="col-6">
                                        <div class="border rounded-3 p-2 h-100 bg-body-tertiary">
                                            <div class="text-muted d-flex align-items-center gap-1 small">
                                                <i class="bi {{ $stat['icon'] }} text-{{ $stat['tone'] }}"></i>
                                                <span>{{ $stat['label'] }}</span>
                                            </div>
                                            <div class="fw-semibold">{{ $stat['value'] }}</div>
                                            @if (! empty($stat['sub']))
                                                <div class="text-muted small">{{ $stat['sub'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            @if (! empty($card['note']))
                                <p class="text-muted small mb-2"><i class="bi bi-info-circle me-1"></i>{{ $card['note'] }}</p>
                            @endif

                            <a href="{{ $card['url'] }}" class="btn btn-outline-primary btn-sm mt-auto align-self-start">
                                Buka {{ $card['title'] }} <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
