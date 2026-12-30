@extends('layouts.app')

@section('title', 'Pengaturan Sertifikat')

@section('page-header')
    <x-page-header title="Pengaturan Sertifikat" subtitle="Identitas organisasi pada sertifikat, masa berlaku default, template default, pemberitahuan verifikasi, dan penomoran sertifikat.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pengaturan Aplikasi', 'url' => route('admin.application-settings.dashboard')],
                ['label' => 'Sertifikat'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('application-settings._nav')
    @include('components.flash')

    <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        Pengaturan ini memakai layanan pengaturan sertifikat yang sama dengan modul Sertifikat Digital. Identitas pada tab Identitas LSP disinkronkan ke sini saat identitas disimpan. Perubahan hanya memengaruhi sertifikat yang diterbitkan berikutnya.
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-award me-1"></i> Identitas &amp; Masa Berlaku</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.application-settings.certificate.update') }}" class="row g-3">
                        @csrf
                        @method('PUT')
                        <div class="col-md-6">
                            <label for="organization_name" class="form-label fw-semibold">Nama Organisasi</label>
                            <input id="organization_name" type="text" name="organization_name" maxlength="150" required class="form-control @error('organization_name') is-invalid @enderror" value="{{ old('organization_name', $setting->organization_name) }}">
                            @error('organization_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="organization_contact" class="form-label fw-semibold">Kontak Organisasi</label>
                            <input id="organization_contact" type="text" name="organization_contact" maxlength="150" class="form-control @error('organization_contact') is-invalid @enderror" value="{{ old('organization_contact', $setting->organization_contact) }}">
                            @error('organization_contact') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-8">
                            <label for="organization_address" class="form-label fw-semibold">Alamat Organisasi</label>
                            <textarea id="organization_address" name="organization_address" rows="2" maxlength="500" class="form-control @error('organization_address') is-invalid @enderror">{{ old('organization_address', $setting->organization_address) }}</textarea>
                            @error('organization_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="organization_website" class="form-label fw-semibold">Situs Web</label>
                            <input id="organization_website" type="text" name="organization_website" maxlength="255" class="form-control @error('organization_website') is-invalid @enderror" value="{{ old('organization_website', $setting->organization_website) }}">
                            @error('organization_website') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="default_validity_years" class="form-label fw-semibold">Masa Berlaku Default (tahun)</label>
                            <input id="default_validity_years" type="number" min="1" max="50" name="default_validity_years" required class="form-control @error('default_validity_years') is-invalid @enderror" value="{{ old('default_validity_years', $setting->default_validity_years) }}">
                            @error('default_validity_years') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-8">
                            <label for="default_template_id" class="form-label fw-semibold">Template Default</label>
                            <select id="default_template_id" name="default_template_id" class="form-select @error('default_template_id') is-invalid @enderror">
                                <option value="">Gunakan template aktif berstatus default</option>
                                @foreach ($templates as $template)
                                    <option value="{{ $template->id }}" @selected((string) old('default_template_id', $setting->default_template_id) === (string) $template->id)>
                                        {{ $template->name }} ({{ $template->code }}, v{{ $template->version }}){{ $template->is_default ? ' - Default' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('default_template_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="verification_notice" class="form-label fw-semibold">Pemberitahuan Halaman Verifikasi Publik</label>
                            <textarea id="verification_notice" name="verification_notice" rows="2" maxlength="1000" class="form-control @error('verification_notice') is-invalid @enderror">{{ old('verification_notice', $setting->verification_notice) }}</textarea>
                            @error('verification_notice') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Pengaturan Sertifikat</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-123 me-1"></i> Penomoran Sertifikat</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.application-settings.certificate.numbering.update') }}" class="row g-3">
                        @csrf
                        @method('PUT')
                        <div class="col-md-6">
                            <label for="organization_code" class="form-label fw-semibold">Kode Organisasi</label>
                            <input id="organization_code" type="text" name="organization_code" maxlength="50" required class="form-control @error('organization_code') is-invalid @enderror" value="{{ old('organization_code', $setting->organization_code) }}">
                            @error('organization_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="number_reset_policy" class="form-label fw-semibold">Kebijakan Reset</label>
                            @php
                                $currentPolicy = old('number_reset_policy', $setting->number_reset_policy instanceof \App\Enums\CertificateNumberResetPolicy ? $setting->number_reset_policy->value : (string) $setting->number_reset_policy);
                            @endphp
                            <select id="number_reset_policy" name="number_reset_policy" required class="form-select @error('number_reset_policy') is-invalid @enderror">
                                @foreach ($resetPolicies as $value => $label)
                                    <option value="{{ $value }}" @selected($currentPolicy === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('number_reset_policy') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="number_format" class="form-label fw-semibold">Format Nomor Sertifikat</label>
                            <input id="number_format" type="text" name="number_format" maxlength="150" required class="form-control font-monospace @error('number_format') is-invalid @enderror" value="{{ old('number_format', $setting->number_format) }}">
                            @error('number_format') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Token: {org}, {scheme}, {year}, {month}, {sequence}.</div>
                        </div>
                        <div class="col-12">
                            <label for="number_sequence_length" class="form-label fw-semibold">Panjang Urutan Angka</label>
                            <input id="number_sequence_length" type="number" min="3" max="12" name="number_sequence_length" required class="form-control @error('number_sequence_length') is-invalid @enderror" value="{{ old('number_sequence_length', $setting->number_sequence_length) }}">
                            @error('number_sequence_length') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Penomoran</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
