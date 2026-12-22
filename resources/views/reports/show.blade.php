@extends('layouts.app')

@section('title', $catalog['title'])

@php
    $showRoute = route(\App\Modules\Reports\Support\ReportCatalog::routeName($reportKey, 'index'));
    $exportRoute = route(\App\Modules\Reports\Support\ReportCatalog::routeName($reportKey, 'export'));
    $columnCount = count($catalog['columns']);
    $internalLabel = config('sim_serti.reports.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO');
@endphp

@section('page-header')
    <x-page-header :title="$catalog['title']" :subtitle="$catalog['description']">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Laporan', 'url' => route('admin.reports.dashboard')],
                ['label' => $catalog['title']],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.reports.dashboard', $filter->exportQuery()) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-speedometer2 me-1"></i> Dashboard Laporan
            </a>
            @foreach ($exportLinks as $format => $link)
                <a href="{{ $link['url'] }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-download me-1"></i> {{ $link['label'] }}
                </a>
            @endforeach
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if ($financeTabs !== null)
        <ul class="nav nav-tabs mb-3">
            @foreach ($financeTabs as $tab)
                <li class="nav-item">
                    <a href="{{ $tab['url'] }}" class="nav-link {{ $tab['active'] ? 'active' : '' }}" @if ($tab['active']) aria-current="page" @endif>
                        <i class="bi {{ $tab['key'] === 'finance' ? 'bi-cash-stack' : ($tab['key'] === 'finance_invoices' ? 'bi-receipt' : 'bi-credit-card') }} me-1"></i>
                        {{ $tab['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="alert alert-info d-flex flex-wrap align-items-center gap-2 justify-content-between" role="alert">
        <div class="small d-flex align-items-start gap-2">
            <i class="bi bi-shield-lock-fill mt-1"></i>
            <div>
                <span class="badge text-bg-dark me-2">{{ $internalLabel }}</span>
                {{ $catalog['description'] }}
                <span class="d-block text-muted small mt-1">Dokumen internal, bukan dokumen resmi BNSP.</span>
            </div>
        </div>
        <span class="badge text-bg-light border">Periode: {{ $filter->periodLabel() }}</span>
    </div>

    @if (! empty($catalog['note']))
        <div class="alert alert-warning small" role="note">
            <i class="bi bi-exclamation-triangle me-1"></i>{{ $catalog['note'] }}
        </div>
    @endif

    <div class="row g-3 mb-3">
        @foreach ($stats as $stat)
            <div class="col-6 col-md-3">
                <div class="card sim-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="text-muted small">{{ $stat['label'] }}</div>
                                <div class="fs-5 fw-semibold">{{ $stat['value'] }}</div>
                                @if (! empty($stat['sub']))
                                    <div class="text-muted small">{{ $stat['sub'] }}</div>
                                @endif
                            </div>
                            <i class="bi {{ $stat['icon'] }} fs-4 text-{{ $stat['tone'] }}"></i>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header fw-semibold"><i class="bi bi-funnel me-1"></i> Filter Laporan</div>
        <div class="card-body">
            <form method="GET" action="{{ $showRoute }}" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="r-date-from">Dari Tanggal</label>
                    <input id="r-date-from" type="date" name="date_from" class="form-control" value="{{ $filter->dateFromInput }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="r-date-to">Sampai Tanggal</label>
                    <input id="r-date-to" type="date" name="date_to" class="form-control" value="{{ $filter->dateToInput }}">
                </div>
                <div class="col-6 col-md-1">
                    <label class="form-label small fw-semibold" for="r-year">Tahun</label>
                    <input id="r-year" type="number" name="year" class="form-control" min="2000" max="2100" value="{{ $filter->year }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="r-month">Bulan</label>
                    <select id="r-month" name="month" class="form-select">
                        <option value="">Semua</option>
                        @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $value => $label)
                            <option value="{{ $value }}" @selected($filter->month === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($visibleFilters['scheme'])
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="r-scheme">Skema</label>
                        <select id="r-scheme" name="scheme_id" class="form-select">
                            <option value="">Semua</option>
                            @foreach ($schemes as $scheme)
                                <option value="{{ $scheme->id }}" @selected($filter->schemeId === $scheme->id)>{{ $scheme->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if ($visibleFilters['mitra'])
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="r-mitra">Mitra</label>
                        <select id="r-mitra" name="mitra_id" class="form-select">
                            <option value="">Semua</option>
                            @foreach ($mitras as $mitra)
                                <option value="{{ $mitra->id }}" @selected($filter->mitraId === $mitra->id)>{{ $mitra->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if ($visibleFilters['tuk'])
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="r-tuk">TUK</label>
                        <select id="r-tuk" name="tuk_id" class="form-select">
                            <option value="">Semua</option>
                            @foreach ($tuks as $tuk)
                                <option value="{{ $tuk->id }}" @selected($filter->tukId === $tuk->id)>{{ $tuk->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if ($visibleFilters['assessor'])
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="r-assessor">Asesor</label>
                        <select id="r-assessor" name="assessor_id" class="form-select">
                            <option value="">Semua</option>
                            @foreach ($assessors as $assessor)
                                <option value="{{ $assessor->id }}" @selected($filter->assessorId === $assessor->id)>{{ $assessor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if ($visibleFilters['status'] && ! empty($catalog['status_options']))
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="r-status">{{ $catalog['status_label'] ?? 'Status' }}</label>
                        <select id="r-status" name="status" class="form-select">
                            <option value="">Semua</option>
                            @foreach ($catalog['status_options'] as $value => $label)
                                <option value="{{ $value }}" @selected($filter->status === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @foreach ($catalog['extra_filters'] as $extraKey => $definition)
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="r-extra-{{ $extraKey }}">{{ $definition['label'] }}</label>
                        @if (($definition['type'] ?? 'text') === 'select')
                            <select id="r-extra-{{ $extraKey }}" name="{{ $extraKey }}" class="form-select">
                                <option value="">Semua</option>
                                @foreach ($definition['options'] as $value => $label)
                                    <option value="{{ $value }}" @selected($filter->extraValue($extraKey) === (string) $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        @else
                            <input id="r-extra-{{ $extraKey }}" type="text" name="{{ $extraKey }}" class="form-control" maxlength="100" value="{{ $filter->extraValue($extraKey) }}">
                        @endif
                    </div>
                @endforeach
                @if ($visibleFilters['search'])
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold" for="r-search">Pencarian</label>
                        <input id="r-search" type="search" name="search" class="form-control" maxlength="100" placeholder="{{ $catalog['search_placeholder'] }}" value="{{ $filter->search }}">
                    </div>
                @endif
                @if (! empty($catalog['sort_options']))
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold" for="r-sort">Urutkan</label>
                        <select id="r-sort" name="sort" class="form-select">
                            @foreach ($catalog['sort_options'] as $value => $label)
                                <option value="{{ $value }}" @selected($filter->sort === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-1">
                        <label class="form-label small fw-semibold" for="r-direction">Arah</label>
                        <select id="r-direction" name="direction" class="form-select">
                            <option value="asc" @selected($filter->direction === 'asc')>Naik</option>
                            <option value="desc" @selected($filter->direction === 'desc')>Turun</option>
                        </select>
                    </div>
                @endif
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ $showRoute }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold"><i class="bi bi-download me-1"></i> Ekspor Laporan</span>
            <span class="text-muted small">Filter dan scope ekspor sama dengan halaman ini; maksimal {{ number_format((int) config('sim_serti.reports.export_max_rows', 5000), 0, ',', '.') }} baris.</span>
        </div>
        <div class="card-body">
            @if ($exportLinks === [])
                <div class="text-muted small">Anda tidak memiliki izin format ekspor untuk laporan ini.</div>
            @else
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($exportLinks as $format => $link)
                        <a href="{{ $link['url'] }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-file-earmark-arrow-down me-1"></i> Unduh {{ $link['label'] }}
                        </a>
                    @endforeach
                </div>

                <details class="mt-3">
                    <summary class="small fw-semibold">Pilih kolom ekspor</summary>
                    <form method="GET" action="{{ $exportRoute }}" class="row g-2 align-items-end mt-2">
                        @foreach ($exportQuery as $queryKey => $queryValue)
                            @if (is_scalar($queryValue))
                                <input type="hidden" name="{{ $queryKey }}" value="{{ $queryValue }}">
                            @endif
                        @endforeach
                        <div class="col-12">
                            <div class="d-flex flex-wrap gap-3">
                                @foreach ($catalog['columns'] as $column => $definition)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="columns[]" id="export-col-{{ $column }}" value="{{ $column }}" checked>
                                        <label class="form-check-label small" for="export-col-{{ $column }}">{{ $definition['label'] }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold" for="export-format">Format</label>
                            <select id="export-format" name="format" class="form-select form-select-sm">
                                @foreach ($exportLinks as $format => $link)
                                    <option value="{{ $format }}">{{ $link['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-auto">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-download me-1"></i> Unduh Ekspor Terpilih</button>
                        </div>
                    </form>
                </details>
            @endif
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold"><i class="bi bi-table me-1"></i> Data Laporan</span>
            <span class="text-muted small">
                Menampilkan {{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} dari {{ number_format($rows->total(), 0, ',', '.') }} baris
                &middot; diperbarui {{ $generatedAtLabel }} ({{ config('sim_serti.reports.timezone', 'Asia/Jakarta') }})
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        @foreach ($catalog['columns'] as $column => $definition)
                            <th scope="col" class="{{ ($definition['align'] ?? null) === 'end' ? 'text-end' : '' }} text-nowrap">
                                {{ $definition['label'] }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            @foreach ($catalog['columns'] as $column => $definition)
                                @php
                                    $value = $row['display'][$column] ?? '-';
                                    $tone = $row['tone'][$column] ?? null;
                                @endphp
                                <td class="{{ ($definition['align'] ?? null) === 'end' ? 'text-end text-nowrap' : '' }}">
                                    @if (($definition['type'] ?? null) === 'status')
                                        <span class="badge text-bg-{{ $tone ?: 'secondary' }}">{{ $value }}</span>
                                    @else
                                        {{ $value }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $columnCount }}" class="text-center text-muted py-4">
                                Tidak ada data pada periode, filter, dan lingkup akses ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($totals !== [])
                    <tfoot>
                        <tr class="table-light fw-semibold">
                            @foreach ($catalog['columns'] as $column => $definition)
                                <td class="{{ ($definition['align'] ?? null) === 'end' ? 'text-end text-nowrap' : '' }}">
                                    @if ($loop->first)
                                        Total halaman ini
                                    @elseif (array_key_exists($column, $totals))
                                        @if (($definition['type'] ?? null) === 'money')
                                            {{ \App\Modules\Reports\Support\ReportFormatter::money($totals[$column]) }}
                                        @else
                                            {{ \App\Modules\Reports\Support\ReportFormatter::number($totals[$column]) }}
                                        @endif
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        @if ($rows->hasPages())
            <div class="card-footer bg-body">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
@endsection
