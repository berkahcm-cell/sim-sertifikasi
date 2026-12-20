@extends('layouts.app')

@section('title', 'Template Sertifikat')

@section('page-header')
    <x-page-header title="Template Sertifikat" subtitle="Kelola template sertifikat berversi, ukuran kertas, orientasi, label dokumen, dan template default.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Sertifikat Digital', 'url' => route('certificates.index')],
                ['label' => 'Template'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('certificates.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            @if ($can['create'])
                <a href="{{ route('certificates.templates.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Template
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('certificates._flash')

    <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        Perubahan isi template menaikkan versi minor (mis. 1.0 &rarr; 1.1). Sertifikat yang sudah terbit tetap
        merujuk versi template pada snapshot masing-masing. Template resmi LSP/BNSP belum tersedia; label default
        adalah <strong>{{ config('sim_serti.certificate_pdf_label', 'DRAFT TEMPLATE') }}</strong>.
    </div>

    <div class="card sim-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode / Nama</th>
                        <th>Versi</th>
                        <th>Kertas</th>
                        <th>Label</th>
                        <th>Status</th>
                        <th>Sertifikat</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($templates as $template)
                        <tr>
                            <td class="small">
                                <div class="fw-semibold">{{ $template->name }}</div>
                                <div class="text-muted font-monospace">{{ $template->code }}</div>
                                @if ($template->description)
                                    <div class="text-muted">{{ \Illuminate\Support\Str::limit($template->description, 90) }}</div>
                                @endif
                            </td>
                            <td class="small">
                                <span class="badge text-bg-light border">v{{ $template->version }}</span>
                            </td>
                            <td class="small">
                                {{ $template->paper_size }}
                                <div class="text-muted">{{ $template->orientation === 'landscape' ? 'Lanskap' : 'Potret' }}</div>
                            </td>
                            <td class="small">{{ $template->label }}</td>
                            <td class="small">
                                @if ($template->is_default)
                                    <span class="badge text-bg-primary">Default</span>
                                @endif
                                @if ($template->is_active)
                                    <span class="badge text-bg-success">Aktif</span>
                                @else
                                    <span class="badge text-bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="small">{{ $template->certificates_count ?? 0 }}</td>
                            <td class="text-end text-nowrap">
                                @if ($can['update'])
                                    <a href="{{ route('certificates.templates.edit', $template) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil-square"></i> Ubah
                                    </a>
                                @endif
                                @if ($can['setDefault'] && ! $template->is_default && $template->is_active)
                                    <form method="POST" action="{{ route('certificates.templates.set-default', $template) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            <i class="bi bi-star"></i> Jadikan Default
                                        </button>
                                    </form>
                                @endif
                                @if ($can['activate'] && ! $template->is_active)
                                    <form method="POST" action="{{ route('certificates.templates.activate', $template) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-toggle-on"></i> Aktifkan
                                        </button>
                                    </form>
                                @endif
                                @if ($can['deactivate'] && $template->is_active && ! $template->is_default)
                                    <form method="POST" action="{{ route('certificates.templates.deactivate', $template) }}" class="d-inline" onsubmit="return confirm('Nonaktifkan template ini?')">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-toggle-off"></i> Nonaktifkan
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada template sertifikat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
