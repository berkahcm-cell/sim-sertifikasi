@extends('layouts.app')

@section('title', 'Identitas Aplikasi & LSP')

@section('page-header')
    <x-page-header title="Identitas Aplikasi & LSP" subtitle="Nama aplikasi, identitas LSP, logo, alamat, kontak, situs, footer, serta preferensi zona waktu, bahasa, dan mata uang.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pengaturan Aplikasi', 'url' => route('admin.application-settings.dashboard')],
                ['label' => 'Identitas'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('application-settings._nav')
    @include('components.flash')

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-building me-1"></i> Identitas Aplikasi &amp; Lembaga</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.application-settings.identity.update') }}" class="row g-3">
                        @csrf
                        @method('PUT')

                        <div class="col-md-6">
                            <label for="app_name" class="form-label fw-semibold">Nama Aplikasi</label>
                            <input id="app_name" type="text" name="app_name" maxlength="100" required class="form-control @error('app_name') is-invalid @enderror" value="{{ old('app_name', $identity['app_name']) }}">
                            @error('app_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="lsp_name" class="form-label fw-semibold">Nama LSP</label>
                            <input id="lsp_name" type="text" name="lsp_name" maxlength="150" required class="form-control @error('lsp_name') is-invalid @enderror" value="{{ old('lsp_name', $identity['lsp_name']) }}">
                            @error('lsp_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="lsp_code" class="form-label fw-semibold">Kode Organisasi LSP</label>
                            <input id="lsp_code" type="text" name="lsp_code" maxlength="30" required class="form-control font-monospace @error('lsp_code') is-invalid @enderror" value="{{ old('lsp_code', $identity['lsp_code']) }}">
                            @error('lsp_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="lsp_contact" class="form-label fw-semibold">Kontak LSP</label>
                            <input id="lsp_contact" type="text" name="lsp_contact" maxlength="150" required class="form-control @error('lsp_contact') is-invalid @enderror" value="{{ old('lsp_contact', $identity['lsp_contact']) }}">
                            @error('lsp_contact') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="lsp_email" class="form-label fw-semibold">Email LSP</label>
                            <input id="lsp_email" type="email" name="lsp_email" maxlength="150" class="form-control @error('lsp_email') is-invalid @enderror" value="{{ old('lsp_email', $identity['lsp_email']) }}">
                            @error('lsp_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-8">
                            <label for="lsp_address" class="form-label fw-semibold">Alamat LSP</label>
                            <textarea id="lsp_address" name="lsp_address" rows="2" maxlength="500" required class="form-control @error('lsp_address') is-invalid @enderror">{{ old('lsp_address', $identity['lsp_address']) }}</textarea>
                            @error('lsp_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label for="lsp_website" class="form-label fw-semibold">Situs Web</label>
                            <input id="lsp_website" type="text" name="lsp_website" maxlength="255" class="form-control @error('lsp_website') is-invalid @enderror" value="{{ old('lsp_website', $identity['lsp_website']) }}">
                            @error('lsp_website') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="app_footer_text" class="form-label fw-semibold">Teks Footer Aplikasi</label>
                            <input id="app_footer_text" type="text" name="app_footer_text" maxlength="255" required class="form-control @error('app_footer_text') is-invalid @enderror" value="{{ old('app_footer_text', $identity['app_footer_text']) }}">
                            @error('app_footer_text') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="default_timezone" class="form-label fw-semibold">Zona Waktu</label>
                            <select id="default_timezone" name="default_timezone" class="form-select" required>
                                @foreach ($timezones as $timezone)
                                    <option value="{{ $timezone }}" @selected(old('default_timezone', $identity['default_timezone']) === $timezone)>{{ $timezone }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="default_locale" class="form-label fw-semibold">Bahasa</label>
                            <select id="default_locale" name="default_locale" class="form-select" required>
                                @foreach ($locales as $value => $label)
                                    <option value="{{ $value }}" @selected(old('default_locale', $identity['default_locale']) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="default_currency" class="form-label fw-semibold">Mata Uang</label>
                            <select id="default_currency" name="default_currency" class="form-select" required>
                                @foreach ($currencies as $value => $label)
                                    <option value="{{ $value }}" @selected(old('default_currency', $identity['default_currency']) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Identitas</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sim-card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-image me-1"></i> Logo Aplikasi</div>
                <div class="card-body">
                    @if ($identity['lsp_logo_path'])
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <img src="{{ route('app.logo') }}?v={{ md5($identity['lsp_logo_path']) }}" alt="Logo aplikasi" class="img-thumbnail" style="max-height: 96px; max-width: 140px;">
                            <span class="small text-muted text-break">{{ basename($identity['lsp_logo_path']) }}</span>
                        </div>
                    @else
                        <div class="text-muted small mb-3"><i class="bi bi-image me-1"></i> Belum ada logo. Layout memakai ikon bawaan.</div>
                    @endif

                    <form method="POST" action="{{ route('admin.application-settings.identity.logo.upload') }}" enctype="multipart/form-data" class="mb-2">
                        @csrf
                        <label for="logo" class="form-label small fw-semibold">Unggah Logo (JPG/PNG/WEBP, maks. 2 MB)</label>
                        <input id="logo" type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" required class="form-control form-control-sm @error('logo') is-invalid @enderror">
                        @error('logo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <button type="submit" class="btn btn-outline-primary btn-sm mt-2"><i class="bi bi-upload me-1"></i> Unggah</button>
                    </form>

                    @if ($identity['lsp_logo_path'])
                        <form method="POST" action="{{ route('admin.application-settings.identity.logo.delete') }}" onsubmit="return confirm('Hapus logo aplikasi?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i> Hapus Logo</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-link-45deg me-1"></i> Integrasi</div>
                <div class="card-body small">
                    Perubahan identitas otomatis dipakai pada layout aplikasi, halaman tamu, laporan, kop dokumen administrasi asesmen, serta disinkronkan ke identitas sertifikat yang sudah ada.
                </div>
            </div>
        </div>
    </div>
@endsection
