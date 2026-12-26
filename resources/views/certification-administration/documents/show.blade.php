@extends('layouts.app')

@section('title', 'Detail Dokumen Administrasi')

@section('page-header')
    <x-page-header :title="$document->title" :subtitle="'Registri dokumen internal: '.$document->registry_key">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Administrasi Asesmen', 'url' => route('admin.assessment-admin.documents.index')],
                ['label' => 'Detail Dokumen'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.documents.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php $statusEnum = \App\Modules\CertificationAdministration\Support\DocumentStatus::tryFrom((string) $document->status); @endphp
    <div class="row g-3">
        <div class="col-12 col-xl-5">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i> Identitas Dokumen</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr><th style="width: 42%;">Jenis Dokumen</th><td>{{ \App\Modules\CertificationAdministration\Support\DocumentType::tryFrom((string) $document->document_type)?->label() ?? $document->document_type }}</td></tr>
                            <tr><th>Nomor Dokumen</th><td>{{ $document->document_number ?: 'DRAFT - belum bernomor' }}</td></tr>
                            <tr><th>Versi</th><td>{{ $document->version }}</td></tr>
                            <tr><th>Status</th><td><span class="badge text-bg-{{ $statusEnum?->badgeClass() ?? 'secondary' }}">{{ $statusEnum?->label() ?? $document->statusLabel() }}</span></td></tr>
                            <tr><th>Template</th><td>{{ $document->template?->code ?? 'Bawaan internal' }} @if ($document->template) v{{ $document->template->version }} @endif</td></tr>
                            <tr><th>Jadwal</th><td>{{ $document->schedule?->schedule_number ?? '-' }} - {{ $document->schedule?->title ?? '-' }}</td></tr>
                            <tr><th>TUK</th><td>{{ $document->tuk?->name ?? '-' }}</td></tr>
                            <tr><th>Skema</th><td>{{ $document->scheme?->name ?? '-' }}</td></tr>
                            <tr><th>Asesor</th><td>{{ $document->assessor?->user?->name ?? $document->assessor?->name ?? '-' }}</td></tr>
                            <tr><th>Dibuat Oleh</th><td>{{ $document->creator?->name ?? '-' }}</td></tr>
                            <tr><th>Direview Oleh</th><td>{{ $document->reviewer?->name ?? '-' }}</td></tr>
                            <tr><th>Difinalisasi Oleh</th><td>{{ $document->finalizer?->name ?? '-' }}</td></tr>
                            <tr><th>Jumlah Cetak</th><td>{{ (int) $document->print_count }}x</td></tr>
                            <tr><th>Pertama Dicetak</th><td>{{ $document->first_printed_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</td></tr>
                            <tr><th>Terakhir Dicetak</th><td>{{ $document->last_printed_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</td></tr>
                            <tr><th>Alasan Revisi</th><td>{{ $document->revision_reason ?: '-' }}</td></tr>
                            <tr><th>Hash Konten</th><td class="small text-break">{{ $document->content_hash ?: '-' }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            @if (! empty($document->metadata))
                <div class="card sim-card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-braces me-1"></i> Metadata</div>
                    <div class="card-body">
                        <pre class="small mb-0" style="white-space: pre-wrap;">{{ json_encode($document->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>
                </div>
            @endif

            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-printer me-1"></i> Riwayat Cetak Dokumen</div>
                <div class="list-group list-group-flush">
                    @forelse ($printLogs as $log)
                        <div class="list-group-item small">
                            <div class="d-flex justify-content-between gap-2">
                                <span class="fw-semibold text-uppercase">{{ $log->action }} ({{ $log->format }})</span>
                                <span class="text-muted">{{ $log->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</span>
                            </div>
                            <div class="text-muted">Oleh {{ $log->printer?->name ?? '-' }} &middot; Nomor {{ $log->document_number ?: 'DRAFT' }}</div>
                        </div>
                    @empty
                        <div class="list-group-item text-muted small">Belum ada riwayat cetak.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-7">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Riwayat Perubahan Dokumen</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Waktu</th><th>Aksi</th><th>Status</th><th>Versi</th><th>Oleh</th><th>Alasan</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($histories as $history)
                                <tr>
                                    <td class="small">{{ $history->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td>
                                    <td class="small fw-semibold">{{ $history->action }}</td>
                                    <td class="small">{{ $history->from_status ?: '-' }} &rarr; {{ $history->to_status ?: '-' }}</td>
                                    <td class="small">{{ $history->version ?? '-' }}</td>
                                    <td class="small">{{ $history->actor?->name ?? '-' }}</td>
                                    <td class="small">{{ $history->reason ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat perubahan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
