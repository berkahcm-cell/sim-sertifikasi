@extends('layouts.app')

@section('title', 'Pengaturan Sertifikat')

@section('page-header')
    <x-page-header title="Pengaturan Sertifikat" subtitle="Identitas organisasi pada sertifikat, masa berlaku default, template default, dan pemberitahuan verifikasi publik.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Sertifikat Digital', 'url' => route('certificates.index')],
                ['label' => 'Pengaturan'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('certificates.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <a href="{{ route('certificates.numbering.edit') }}" class="btn btn-outline-primary">
                <i class="bi bi-123 me-1"></i> Pengaturan Penomoran
            </a>
            <a href="{{ route('certificates.templates.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-layout-text-window-reverse me-1"></i> Template
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('certificates._flash')

    <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        Identitas organisasi, alamat, kontak, dan situs di bawah adalah placeholder yang dapat diubah Superadmin.
        Template resmi LSP/BNSP belum tersedia. Nilai ini dipakai pada penerbitan berikutnya, bukan mengubah snapshot sertifikat lama.
    </div>

    <div class="card sim-card">
        <div class="card-body">
            <form method="POST" action="{{ route('certificates.settings.update') }}" class="row g-3">
                @csrf
                @method('PUT')

                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="organization_name">Nama Organisasi</label>
                    <input id="organization_name" type="text" name="organization_name" maxlength="150" required
                           class="form-control @error('organization_name') is-invalid @enderror"
                           value="{{ old('organization_name', $setting->organization_name) }}">
                    @error('organization_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="organization_contact">Kontak Organisasi</label>
                    <input id="organization_contact" type="text" name="organization_contact" maxlength="150"
                           class="form-control @error('organization_contact') is-invalid @enderror"
                           value="{{ old('organization_contact', $setting->organization_contact) }}">
                    @error('organization_contact') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-8">
                    <label class="form-label fw-semibold" for="organization_address">Alamat Organisasi</label>
                    <textarea id="organization_address" name="organization_address" rows="2" maxlength="500"
                              class="form-control @error('organization_address') is-invalid @enderror">{{ old('organization_address', $setting->organization_address) }}</textarea>
                    @error('organization_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold" for="organization_website">Situs Web Organisasi</label>
                    <input id="organization_website" type="text" name="organization_website" maxlength="255"
                           class="form-control @error('organization_website') is-invalid @enderror"
                           value="{{ old('organization_website', $setting->organization_website) }}">
                    @error('organization_website') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold" for="default_validity_years">Masa Berlaku Default (tahun)</label>
                    <input id="default_validity_years" type="number" name="default_validity_years" min="1" max="50" required
                           class="form-control @error('default_validity_years') is-invalid @enderror"
                           value="{{ old('default_validity_years', $setting->default_validity_years) }}">
                    @error('default_validity_years') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-8">
                    <label class="form-label fw-semibold" for="default_template_id">Template Default</label>
                    <select id="default_template_id" name="default_template_id"
                            class="form-select @error('default_template_id') is-invalid @enderror">
                        <option value="">Gunakan template aktif berstatus default</option>
                        @foreach ($templates as $template)
                            <option value="{{ $template->id }}" @selected((string) old('default_template_id', $setting->default_template_id) === (string) $template->id)>
                                {{ $template->name }} ({{ $template->code }}, v{{ $template->version }}){{ $template->is_default ? ' — Default' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('default_template_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold" for="verification_notice">Pemberitahuan Halaman Verifikasi Publik</label>
                    <textarea id="verification_notice" name="verification_notice" rows="2" maxlength="1000"
                              class="form-control @error('verification_notice') is-invalid @enderror">{{ old('verification_notice', $setting->verification_notice) }}</textarea>
                    @error('verification_notice') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">Ditampilkan pada halaman verifikasi publik; jangan mencantumkan data pribadi atau data internal.</div>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Pengaturan</button>
                    <a href="{{ route('certificates.index') }}" class="btn btn-outline-secondary ms-1">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
