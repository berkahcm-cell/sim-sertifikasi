@extends('layouts.app')

@section('title', 'Arsip Dokumen')

@section('page-header')
    <x-page-header title="Arsip Dokumen" subtitle="Arsip dokumen final dan paket laporan fisik beserta metadata arsip. Berkas paket tersimpan pada penyimpanan privat.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => 'Arsip Dokumen'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.physical-admin.archive.index') }}" class="row g-2 align-items-end">
                @include('physical-certification-administration.partials.filters', ['filters' => $filters, 'options' => $options, 'showStatus' => false])
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="doc-type">Jenis Dokumen</label>
                    <select id="doc-type" name="document_type" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($documentTypes as $value => $label)
                            <option value="{{ $value }}" @selected($selectedType === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.physical-admin.archive.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-file-earmark-check me-1"></i> Arsip Dokumen Final</span>
            <span class="badge text-bg-light border">Total {{ $documents->total() }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Dokumen</th><th>Jenis</th><th>Nomor / Versi</th><th>Status</th><th>Kegiatan / TUK</th><th>Finalisasi</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($documents as $document)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $document->title }}</div>
                                <div class="small text-muted">Hash {{ substr((string) $document->snapshot_hash, 0, 12) }}</div>
                            </td>
                            <td class="small">{{ \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::tryFrom($document->document_type)?->shortLabel() ?? $document->document_type }}</td>
                            <td class="small">{{ $document->document_number ?: '-' }} / v{{ $document->version }}</td>
                            <td><span class="badge text-bg-{{ $document->statusEnum()?->badgeClass() ?? 'secondary' }}">{{ $document->statusLabel() }}</span></td>
                            <td class="small">{{ $document->schedule?->schedule_number ?? '-' }} &middot; {{ $document->tuk?->name ?? '-' }}</td>
                            <td class="small">{{ $document->finalizer?->name ?? '-' }}<br>{{ $document->finalized_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</td>
                            <td><a href="{{ route('admin.physical-admin.documents.show', $document->id) }}" class="btn btn-outline-primary btn-sm">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada dokumen final pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($documents->hasPages())
            <div class="card-footer bg-white">{{ $documents->links() }}</div>
        @endif
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-archive me-1"></i> Arsip Paket Laporan Fisik</span>
            <span class="badge text-bg-light border">Total {{ $packages->total() }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Paket</th><th>Jenis</th><th>Nomor</th><th>Status</th><th>Kegiatan / TUK</th><th>Berkas Privat</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($packages as $package)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $package->title }}</div>
                                <div class="small text-muted">{{ $package->items->where('include', true)->count() }} dokumen disertakan</div>
                            </td>
                            <td class="small">{{ \App\Modules\PhysicalCertificationAdministration\Support\PackageType::tryFrom($package->package_type)?->label() ?? $package->package_type }}</td>
                            <td class="small">{{ $package->package_number ?: '-' }}</td>
                            <td><span class="badge text-bg-{{ $package->status === 'archived' ? 'dark' : 'success' }}">{{ ucfirst($package->status) }}</span></td>
                            <td class="small">{{ $package->schedule?->schedule_number ?? '-' }} &middot; {{ $package->tuk?->name ?? '-' }}</td>
                            <td class="small">{{ $package->file_path ? basename($package->file_path) : '-' }}<div class="text-muted">{{ number_format((int) $package->file_size, 0, ',', '.') }} byte</div></td>
                            <td>
                                <a href="{{ route('admin.physical-admin.packages.show', $package->id) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                                @if ($package->file_path)
                                    <a href="{{ route('admin.physical-admin.packages.download', $package->id) }}" class="btn btn-outline-secondary btn-sm">Unduh</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada paket final/arsip pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($packages->hasPages())
            <div class="card-footer bg-white">{{ $packages->links() }}</div>
        @endif
    </div>
@endsection
