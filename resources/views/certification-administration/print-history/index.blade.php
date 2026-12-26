@extends('layouts.app')

@section('title', 'Riwayat Cetak Dokumen')

@section('page-header')
    <x-page-header title="Riwayat Cetak Dokumen Administrasi" subtitle="Jejak audit pencetakan dan unduhan PDF dokumen internal LSP Komsindo dengan log PII minimal serta scoping peran.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Riwayat Cetak'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.documents.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-folder2-open me-1"></i> Administrasi Asesmen</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.print-history.index') }}" class="row g-2 align-items-end">
                @include('certification-administration.partials.schedule-filters', ['filters' => $filters, 'options' => $options, 'showStatus' => false, 'showAssessor' => true])
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="ph-type">Jenis Dokumen</label>
                    <select id="ph-type" name="document_type" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($documentTypes as $value => $label)
                            <option value="{{ $value }}" @selected(($extra['document_type'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="ph-printer">ID Pencetak</label>
                    <input id="ph-printer" type="number" min="1" name="printed_by" class="form-control" value="{{ $extra['printed_by'] ?? '' }}" placeholder="Opsional">
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.assessment-admin.print-history.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-clock-history me-1"></i> Log Riwayat Cetak</span>
            <span class="badge text-bg-light border">Total {{ $logs->total() }} entri</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Waktu</th>
                        <th>Dokumen</th>
                        <th>Nomor</th>
                        <th>Aksi / Format</th>
                        <th>Pencetak</th>
                        <th>Jadwal / TUK / Skema</th>
                        <th>Dokumen Registri</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="small">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</td>
                            <td class="small">{{ \App\Modules\CertificationAdministration\Support\DocumentType::tryFrom((string) $log->document_type)?->label() ?? $log->document_type }}</td>
                            <td class="small">{{ $log->document_number ?: 'DRAFT - belum bernomor' }}</td>
                            <td class="small"><span class="badge text-bg-secondary text-uppercase">{{ $log->action }}</span> <span class="badge text-bg-light border text-uppercase">{{ $log->format }}</span></td>
                            <td class="small">{{ $log->printer?->name ?? '-' }}</td>
                            <td class="small">
                                <div>{{ $log->schedule?->schedule_number ?? '-' }}</div>
                                <div class="text-muted">{{ $log->tuk?->name ?? '-' }} &middot; {{ $log->scheme?->name ?? '-' }}</div>
                            </td>
                            <td class="small">
                                @if ($log->document)
                                    <a href="{{ route('admin.assessment-admin.documents.show', $log->document->id) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat cetak dalam lingkup dan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="card-footer bg-white">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
