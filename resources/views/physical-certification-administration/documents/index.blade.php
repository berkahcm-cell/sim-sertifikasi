@extends('layouts.app')

@section('title', $type->label())

@section('page-header')
    <x-page-header :title="$type->label()" :subtitle="$type->value === 'surat_keterangan_tuk' ? 'Surat Keterangan Penggunaan Tempat Uji Kompetensi untuk Kegiatan Sertifikasi (dokumen internal LSP, bukan lisensi resmi BNSP).' : 'Registri dokumen '.$type->label().' beserta alur draft, pemeriksaan, persetujuan, finalisasi, dan koreksi berversi.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => $type->shortLabel()],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.physical-admin.activities.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-calendar3 me-1"></i> Daftar Kegiatan</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-secondary small">
        <i class="bi bi-shield-check me-1"></i>
        Dokumen berlabel <strong>{{ config('sim_serti.physical_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO') }}</strong>. Template internal LSP, bukan format resmi BNSP.
        @if ($type->value === 'surat_keterangan_tuk')
            Surat ini menyatakan penggunaan TUK untuk kegiatan sertifikasi dan bukan lisensi atau pengakuan resmi BNSP.
        @endif
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.physical-admin.documents.'.$type->menuSlug().'.index') }}" class="row g-2 align-items-end">
                @include('physical-certification-administration.partials.filters', ['filters' => $filters, 'options' => $options, 'showStatus' => false])
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold" for="doc-status">Status Dokumen</label>
                    <select id="doc-status" name="document_status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['document_status'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.physical-admin.documents.'.$type->menuSlug().'.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-folder2-open me-1"></i> Dokumen {{ $type->shortLabel() }}</span>
            <span class="badge text-bg-light border">Total {{ $documents->total() }} dokumen</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Judul</th>
                        <th>Nomor</th>
                        <th>Versi</th>
                        <th>Status</th>
                        <th>Kegiatan / TUK / Skema</th>
                        <th>Diperbarui</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documents as $document)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $document->title }}</div>
                                <div class="text-muted small">{{ $document->creator?->name ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $document->document_number ?: 'Belum bernomor' }}</td>
                            <td class="small">{{ $document->version }}</td>
                            <td><span class="badge text-bg-{{ $document->statusEnum()?->badgeClass() ?? 'secondary' }}">{{ $document->statusLabel() }}</span></td>
                            <td class="small">
                                <div>{{ $document->schedule?->schedule_number ?? '-' }}</div>
                                <div class="text-muted">{{ $document->tuk?->name ?? '-' }} &middot; {{ $document->scheme?->name ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $document->updated_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') }}</td>
                            <td><a href="{{ route('admin.physical-admin.documents.show', $document->id) }}" class="btn btn-outline-primary btn-sm">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada dokumen {{ $type->label() }} pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($documents->hasPages())
            <div class="card-footer bg-white">{{ $documents->links() }}</div>
        @endif
    </div>

    @if (auth()->user()?->can('physical-admin.documents.create'))
        <div class="card sim-card">
            <div class="card-header fw-semibold"><i class="bi bi-plus-circle me-1"></i> Buat Draft dari Kegiatan</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Kegiatan</th><th>Tanggal</th><th>Skema / TUK</th><th>Status</th><th>Dokumen</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($activities as $activity)
                            @php $existing = $existingBySchedule->get($activity->id); @endphp
                            <tr>
                                <td>{{ $activity->schedule_number ?: '#'.$activity->id }} &middot; {{ $activity->title ?: $activity->scheme?->name }}</td>
                                <td class="small">{{ $activity->assessment_date?->format('d-m-Y') ?? '-' }}</td>
                                <td class="small">{{ $activity->scheme?->name ?? '-' }} &middot; {{ $activity->tuk?->name ?? '-' }}</td>
                                <td class="small">{{ $activity->status?->label() ?? '-' }}</td>
                                <td>
                                    @if ($existing)
                                        <span class="badge text-bg-{{ $existing->statusEnum()?->badgeClass() ?? 'secondary' }}">{{ $existing->statusLabel() }}</span>
                                    @else
                                        <span class="badge text-bg-light border">Belum dibuat</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($existing)
                                        <a href="{{ route('admin.physical-admin.documents.show', $existing->id) }}" class="btn btn-outline-primary btn-sm">Kelola</a>
                                    @else
                                        <form method="POST" action="{{ route('admin.physical-admin.documents.create', $activity->id) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="document_type" value="{{ $type->value }}">
                                            <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-plus-lg me-1"></i> Buat Draft</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada kegiatan pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
