@extends('layouts.app')

@section('title', 'Ubah Template Dokumen')

@section('page-header')
    <x-page-header :title="'Ubah Template: '.$template->name" :subtitle="'Kode '.$template->code.' - versi '.$template->version.' - '.($template->is_active ? 'Aktif' : 'Tidak Aktif')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Template Dokumen', 'url' => route('admin.assessment-admin.templates.index')],
                ['label' => 'Ubah'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.templates.preview', $template->id) }}" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener"><i class="bi bi-eye me-1"></i> Pratinjau</a>
            <a href="{{ route('admin.assessment-admin.templates.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-7">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-image me-1"></i> Logo Template</div>
                <div class="card-body">
                    @if ($template->logo_path)
                        <div class="mb-2 small text-muted">
                            Logo tersimpan privat: <code>{{ $template->logo_path }}</code> ({{ $template->logo_mime ?: 'image' }}).
                        </div>
                    @else
                        <div class="mb-2 small text-muted">Belum ada logo template. Dokumen memakai logo bawaan konfigurasi bila tersedia, atau tanpa logo.</div>
                    @endif
                    <form method="POST" action="{{ route('admin.assessment-admin.templates.logo', $template->id) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-12 col-md-8">
                            <label class="form-label small fw-semibold" for="tpl-logo">Unggah Logo (JPG/PNG)</label>
                            <input type="file" id="tpl-logo" name="logo" accept="image/jpeg,image/png" class="form-control @error('logo') is-invalid @enderror" required>
                            @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Maksimal {{ (int) config('sim_serti.assessment_admin.template_max_kb', 2048) }} KB. Disimpan privat di disk lokal.</div>
                        </div>
                        <div class="col-12 col-md-4">
                            <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-upload me-1"></i> Unggah Logo</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i> Informasi Template</div>
                <div class="card-body">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr><th style="width: 45%;">Dokumen Terkait</th><td>{{ (int) ($template->documents_count ?? 0) }} dokumen</td></tr>
                            <tr><th>Kertas</th><td>{{ $template->paper_size }} {{ $template->orientationLabel() }}</td></tr>
                            <tr><th>Dibuat</th><td>{{ $template->creator?->name ?? '-' }} &middot; {{ $template->created_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</td></tr>
                            <tr><th>Diperbarui</th><td>{{ $template->updater?->name ?? '-' }} &middot; {{ $template->updated_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i') ?? '-' }}</td></tr>
                        </tbody>
                    </table>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        @if ($template->is_active)
                            <form method="POST" action="{{ route('admin.assessment-admin.templates.deactivate', $template->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-dark btn-sm">Nonaktifkan Template</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.assessment-admin.templates.activate', $template->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-success btn-sm">Aktifkan Template</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.assessment-admin.templates.update', $template->id) }}" novalidate>
        @csrf
        @method('PUT')
        @include('certification-administration.templates._form', [
            'template' => $template,
            'typeOptions' => $typeOptions,
            'signers' => $signers,
        ])
        <div class="d-flex flex-wrap justify-content-end gap-2">
            <a href="{{ route('admin.assessment-admin.templates.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
        </div>
    </form>
@endsection
