@extends('layouts.app')

@section('title', 'Dashboard Administrasi dan Pelaporan Fisik')

@section('page-header')
    <x-page-header title="Dashboard Administrasi dan Pelaporan Fisik" subtitle="Ringkasan kegiatan sertifikasi, status dokumen fisik, checklist, dan kesiapan paket laporan berdasarkan data PostgreSQL nyata sesuai lingkup peran Anda.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Dashboard Administrasi dan Pelaporan Fisik'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.physical-admin.activities.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-calendar3 me-1"></i> Daftar Kegiatan</a>
            <a href="{{ route('admin.physical-admin.packages.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-folder2-open me-1"></i> Paket Laporan Fisik</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-secondary small" role="alert">
        <i class="bi bi-shield-lock me-1"></i>
        <strong>{{ config('sim_serti.physical_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO') }}</strong> &middot;
        Seluruh dokumen merupakan template internal LSP KOMSINDO dan tidak mengklaim nomor formulir atau format resmi BNSP. Data mengikuti lingkup peran Anda.
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.physical-admin.dashboard') }}" class="row g-2 align-items-end">
                @include('physical-certification-administration.partials.filters', ['filters' => $filters, 'options' => $options, 'showStatus' => true, 'scheduleStatuses' => $scheduleStatuses])
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="filter-doc-status">Status Dokumen</label>
                    <select id="filter-doc-status" name="document_status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($documentStatuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['document_status'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.physical-admin.dashboard') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
                <div class="col-12 text-muted small mt-1">Periode aktif: <strong>{{ $data['periodLabel'] }}</strong> &middot; Zona waktu {{ config('sim_serti.physical_admin.timezone', 'Asia/Jakarta') }}.</div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        @foreach ($data['stats'] as $stat)
            <div class="col-6 col-lg-4 col-xxl-2">
                <div class="card sim-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="text-muted small">{{ $stat['label'] }}</div>
                                <div class="fs-4 fw-semibold">{{ number_format((int) $stat['value'], 0, ',', '.') }}</div>
                            </div>
                            <i class="bi {{ $stat['icon'] }} fs-4 text-{{ $stat['variant'] }}"></i>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-6">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-calendar3 me-1"></i> Kegiatan Terbaru</div>
                <div class="list-group list-group-flush">
                    @forelse ($data['recentActivities'] as $activity)
                        <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold">{{ $activity->schedule_number ?: '#'.$activity->id }} &middot; {{ $activity->title ?: $activity->scheme?->name }}</div>
                                <div class="small text-muted">{{ $activity->assessment_date?->format('d-m-Y') }} &middot; {{ $activity->scheme?->name ?? '-' }} &middot; {{ $activity->tuk?->name ?? '-' }}</div>
                            </div>
                            <a href="{{ route('admin.physical-admin.activities.show', $activity->id) }}" class="btn btn-outline-primary btn-sm">Pusat Dokumen</a>
                        </div>
                    @empty
                        <div class="list-group-item text-muted small">Belum ada kegiatan pada filter ini dalam lingkup Anda.</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-file-earmark-text me-1"></i> Dokumen Terbaru</div>
                <div class="list-group list-group-flush">
                    @forelse ($data['recentDocuments'] as $document)
                        <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold">{{ $document->title }}</div>
                                <div class="small text-muted">{{ $document->document_number ?: 'Belum bernomor' }} &middot; {{ $document->statusLabel() }}</div>
                            </div>
                            <a href="{{ route('admin.physical-admin.documents.show', $document->id) }}" class="btn btn-outline-secondary btn-sm">Detail</a>
                        </div>
                    @empty
                        <div class="list-group-item text-muted small">Belum ada dokumen pada filter ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mb-4">
        <div class="card-header fw-semibold"><i class="bi bi-collection me-1"></i> Rekapitulasi Dokumen per Jenis</div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Jenis Dokumen</th><th class="text-end">Jumlah</th><th></th></tr></thead>
                <tbody>
                    @foreach ($documentTypes as $value => $label)
                        @php $typeEnum = \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::tryFrom($value); @endphp
                        <tr>
                            <td>{{ $label }}</td>
                            <td class="text-end">{{ number_format((int) ($data['documents']['by_type'][$value] ?? 0), 0, ',', '.') }}</td>
                            <td class="text-end">
                                @if ($typeEnum)
                                    <a href="{{ route('admin.physical-admin.documents.'.$typeEnum->menuSlug().'.index') }}" class="btn btn-outline-secondary btn-sm">Buka</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-md-4">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Total Paket Laporan</div>
                <div class="fs-4 fw-semibold">{{ $data['packages']['total'] }}</div>
                <div class="small text-muted">Final/arsip: {{ $data['packages']['final'] }} &middot; Belum lengkap: {{ $data['packages']['incomplete'] }} &middot; Siap cetak: {{ $data['packages']['ready'] }}</div>
            </div></div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Checklist Kelengkapan</div>
                <div class="fs-4 fw-semibold">{{ $data['checklists']['total'] }}</div>
                <div class="small text-muted">Belum lengkap: {{ $data['checklists']['incomplete'] }}</div>
            </div></div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card sim-card h-100"><div class="card-body">
                <div class="text-muted small">Status Dokumen</div>
                <div class="small text-muted">
                    Draft: {{ $data['documents']['draft'] }} &middot; Perlu revisi: {{ $data['documents']['need_revision'] }} &middot;
                    Menunggu pemeriksaan: {{ $data['documents']['waiting_review'] }} &middot; Disetujui: {{ $data['documents']['waiting_approval'] }} &middot;
                    Final: {{ $data['documents']['final'] }}
                </div>
            </div></div>
        </div>
    </div>
@endsection
