@extends('layouts.app')

@section('title', 'Template Administrasi Asesmen')

@section('page-header')
    <x-page-header title="Template Administrasi Asesmen" subtitle="Pengaturan default kop, label internal, label draf, nomor lisensi, footer dokumen, serta tautan ke pengelolaan template dan penomoran.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pengaturan Aplikasi', 'url' => route('admin.application-settings.dashboard')],
                ['label' => 'Template Administrasi Asesmen'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($canManageTemplates)
                <a href="{{ route('admin.assessment-admin.templates.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-layout-text-window-reverse me-1"></i> Kelola Template</a>
                <a href="{{ route('admin.assessment-admin.numbering.edit') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-123 me-1"></i> Penomoran per Jenis</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('application-settings._nav')
    @include('components.flash')

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-sliders me-1"></i> Default Dokumen Internal</div>
                <div class="card-body">
                    <p class="small text-muted">Identitas LSP pada kop dokumen mengikuti tab <a href="{{ route('admin.application-settings.identity.edit') }}">Identitas</a>: <strong>{{ $identity['lsp_name'] }}</strong> &middot; {{ $identity['lsp_address'] }} &middot; {{ $identity['lsp_contact'] }}.</p>
                    <form method="POST" action="{{ route('admin.application-settings.assessment.update') }}" class="row g-3">
                        @csrf
                        @method('PUT')
                        <div class="col-md-8">
                            <label for="internal_label" class="form-label fw-semibold">Label Internal Dokumen</label>
                            <input id="internal_label" type="text" name="internal_label" maxlength="150" required class="form-control @error('internal_label') is-invalid @enderror" value="{{ old('internal_label', $assessment['internal_label']) }}">
                            @error('internal_label') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="draft_label" class="form-label fw-semibold">Label Draf</label>
                            <input id="draft_label" type="text" name="draft_label" maxlength="30" required class="form-control @error('draft_label') is-invalid @enderror" value="{{ old('draft_label', $assessment['draft_label']) }}">
                            @error('draft_label') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="license_number" class="form-label fw-semibold">Nomor Lisensi LSP (opsional)</label>
                            <input id="license_number" type="text" name="license_number" maxlength="100" class="form-control @error('license_number') is-invalid @enderror" value="{{ old('license_number', $assessment['license_number']) }}">
                            @error('license_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Default Penomoran</label>
                            <div class="form-control-plaintext small font-monospace">
                                {{ $numbering['assessment_admin_number_format'] }} &middot; org {{ $numbering['assessment_admin_organization_code'] }} &middot; {{ $numbering['assessment_admin_sequence_length'] }} digit
                            </div>
                        </div>
                        <div class="col-12">
                            <label for="footer_text" class="form-label fw-semibold">Footer Default Dokumen (opsional)</label>
                            <textarea id="footer_text" name="footer_text" rows="3" maxlength="500" class="form-control @error('footer_text') is-invalid @enderror">{{ old('footer_text', $assessment['footer_text']) }}</textarea>
                            @error('footer_text') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Dipakai bila template aktif tidak memiliki footer sendiri. Logo dokumen memakai logo dari tab Identitas bila template tidak memiliki logo.</div>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Pengaturan Template</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-layout-text-window-reverse me-1"></i> Template Terdaftar</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light"><tr><th>Kode</th><th>Jenis</th><th>Versi</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($templates as $template)
                                <tr>
                                    <td class="small fw-semibold">{{ $template->code }}</td>
                                    <td class="small">{{ $template->name }}</td>
                                    <td class="small">v{{ $template->version }}</td>
                                    <td class="small">
                                        @if ($template->is_active)
                                            <span class="badge text-bg-success">Aktif</span>
                                        @else
                                            <span class="badge text-bg-secondary">Nonaktif</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada template. Dokumen memakai default internal.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
