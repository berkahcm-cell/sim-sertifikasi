@extends('layouts.app')

@section('title', 'Administrasi Asesmen')

@section('page-header')
    <x-page-header title="Administrasi Asesmen" subtitle="Registri tunggal dokumen administrasi internal LSP Komsindo: daftar hadir, surat tugas, dokumen persiapan, formulir, berita acara, hasil, rekomendasi, dan keputusan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Administrasi Asesmen'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.documents.recap') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-bar-chart-steps me-1"></i> Rekapitulasi Dokumen</a>
            <a href="{{ route('admin.assessment-admin.print-history.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-clock-history me-1"></i> Riwayat Cetak</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-secondary small" role="alert">
        <i class="bi bi-shield-check me-1"></i>
        Dokumen internal administrasi asesmen. Seluruh dokumen berlabel <strong>DOKUMEN INTERNAL LSP KOMSINDO</strong> dan bukan format resmi BNSP/LSP.
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.documents.index') }}" class="row g-2 align-items-end">
                @include('certification-administration.partials.schedule-filters', ['filters' => $filters, 'options' => $options, 'showStatus' => false])
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="doc-type">Jenis Dokumen</label>
                    <select id="doc-type" name="document_type" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($documentTypes as $value => $label)
                            <option value="{{ $value }}" @selected(($extra['document_type'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="doc-status">Status Dokumen</label>
                    <select id="doc-status" name="document_status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($documentStatuses as $value => $label)
                            <option value="{{ $value }}" @selected(($extra['document_status'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.assessment-admin.documents.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-folder2-open me-1"></i> Daftar Dokumen</span>
            <span class="badge text-bg-light border">Total {{ $documents->total() }} dokumen</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Jenis</th>
                        <th>Judul</th>
                        <th>Nomor</th>
                        <th>Versi</th>
                        <th>Status</th>
                        <th>Jadwal / TUK / Skema</th>
                        <th>Cetak</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $document)
                        @php $statusEnum = \App\Modules\CertificationAdministration\Support\DocumentStatus::tryFrom((string) $document->status); @endphp
                        <tr>
                            <td class="small">{{ \App\Modules\CertificationAdministration\Support\DocumentType::tryFrom((string) $document->document_type)?->label() ?? $document->document_type }}</td>
                            <td>
                                <div class="fw-semibold">{{ $document->title }}</div>
                                <div class="text-muted small">{{ $document->registry_key }}</div>
                            </td>
                            <td class="small">{{ $document->document_number ?: 'DRAFT - belum bernomor' }}</td>
                            <td class="small">{{ $document->version }}</td>
                            <td>
                                <span class="badge text-bg-{{ $statusEnum?->badgeClass() ?? 'secondary' }}">{{ $statusEnum?->label() ?? $document->statusLabel() }}</span>
                            </td>
                            <td class="small">
                                <div>{{ $document->schedule?->schedule_number ?? '-' }}</div>
                                <div class="text-muted">{{ $document->tuk?->name ?? '-' }} &middot; {{ $document->scheme?->name ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ (int) $document->print_count }}x</div>
                                <div class="text-muted">{{ $document->last_printed_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? 'Belum dicetak' }}</div>
                            </td>
                            <td>
                                <a href="{{ route('admin.assessment-admin.documents.show', $document->id) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada dokumen administrasi dalam lingkup dan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($documents->hasPages())
            <div class="card-footer bg-white">{{ $documents->links() }}</div>
        @endif
    </div>
@endsection
