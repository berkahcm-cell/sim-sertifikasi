@extends('layouts.app')

@section('title', 'Template Dokumen')

@section('page-header')
    <x-page-header title="Template Dokumen Administrasi" subtitle="Kelola 7 jenis template internal LSP Komsindo: header/kop, logo, footer, penandatangan, orientasi A4, versi, serta aktivasi. Template tidak mengklaim format resmi BNSP.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Template Dokumen'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.numbering.edit') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-123 me-1"></i> Konfigurasi Penomoran</a>
            <a href="{{ route('admin.assessment-admin.templates.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Buat Template</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.templates.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold" for="tpl-type">Jenis Template</label>
                    <select id="tpl-type" name="type" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($typeOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['type'] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label small fw-semibold" for="tpl-active">Status Aktif</label>
                    <select id="tpl-active" name="active" class="form-select">
                        <option value="">Semua</option>
                        <option value="1" @selected(($filters['active'] ?? null) === '1')>Aktif</option>
                        <option value="0" @selected(($filters['active'] ?? null) === '0')>Tidak Aktif</option>
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.assessment-admin.templates.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-layout-text-window-reverse me-1"></i> Daftar Template</span>
            <span class="badge text-bg-light border">Total {{ $templates->total() }} template</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Jenis</th>
                        <th>Versi</th>
                        <th>Kertas</th>
                        <th>Status</th>
                        <th>Dokumen</th>
                        <th>Diperbarui</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($templates as $template)
                        <tr>
                            <td class="small fw-semibold">{{ $template->code }}</td>
                            <td class="small">{{ $template->name }}</td>
                            <td class="small">{{ $typeOptions[$template->document_type] ?? $template->document_type }}</td>
                            <td class="small">v{{ $template->version }}</td>
                            <td class="small">{{ $template->paper_size }} {{ $template->orientationLabel() }}</td>
                            <td class="small">
                                @if ($template->is_active)
                                    <span class="badge text-bg-success">Aktif</span>
                                @else
                                    <span class="badge text-bg-secondary">Tidak Aktif</span>
                                @endif
                            </td>
                            <td class="small">{{ (int) ($template->documents_count ?? 0) }}</td>
                            <td class="small">
                                <div>{{ $template->updater?->name ?? $template->creator?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $template->updated_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="{{ route('admin.assessment-admin.templates.preview', $template->id) }}" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">Pratinjau</a>
                                    <a href="{{ route('admin.assessment-admin.templates.edit', $template->id) }}" class="btn btn-outline-secondary btn-sm">Ubah</a>
                                    @if ($template->is_active)
                                        <form method="POST" action="{{ route('admin.assessment-admin.templates.deactivate', $template->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-dark btn-sm">Nonaktifkan</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.assessment-admin.templates.activate', $template->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-success btn-sm">Aktifkan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Belum ada template dokumen. Dokumen akan memakai header/footer internal bawaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($templates->hasPages())
            <div class="card-footer bg-white">{{ $templates->links() }}</div>
        @endif
    </div>
@endsection
