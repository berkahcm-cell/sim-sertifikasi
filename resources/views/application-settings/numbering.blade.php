@extends('layouts.app')

@section('title', 'Penomoran Dokumen')

@section('page-header')
    <x-page-header title="Penomoran Dokumen" subtitle="Prefiks, kode organisasi, format, dan panjang urutan nomor registrasi, invoice, pembayaran, serta default dokumen administrasi asesmen.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pengaturan Aplikasi', 'url' => route('admin.application-settings.dashboard')],
                ['label' => 'Penomoran Dokumen'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('application-settings._nav')
    @include('components.flash')

    <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        Token yang didukung: <code>{prefix}</code>, <code>{org}</code>, <code>{year}</code>, <code>{month}</code>, <code>{day}</code>, <code>{sequence}</code>.
        Perubahan berlaku untuk nomor yang dibuat setelah disimpan; nomor dokumen yang sudah terbit tidak berubah.
        Penomoran sertifikat diatur pada tab <a href="{{ route('admin.application-settings.certificate.edit') }}">Sertifikat</a>.
    </div>

    <form method="POST" action="{{ route('admin.application-settings.numbering.update') }}">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card sim-card h-100">
                    <div class="card-header fw-semibold"><i class="bi bi-clipboard-plus me-1"></i> Nomor Registrasi</div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label for="registration_number_prefix" class="form-label fw-semibold">Prefiks</label>
                            <input id="registration_number_prefix" type="text" name="registration_number_prefix" class="form-control @error('registration_number_prefix') is-invalid @enderror" value="{{ old('registration_number_prefix', $numbering['registration_number_prefix']) }}" required>
                            @error('registration_number_prefix') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="registration_number_organization_code" class="form-label fw-semibold">Kode Organisasi</label>
                            <input id="registration_number_organization_code" type="text" name="registration_number_organization_code" class="form-control @error('registration_number_organization_code') is-invalid @enderror" value="{{ old('registration_number_organization_code', $numbering['registration_number_organization_code']) }}" required>
                            @error('registration_number_organization_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-8">
                            <label for="registration_number_format" class="form-label fw-semibold">Format</label>
                            <input id="registration_number_format" type="text" name="registration_number_format" class="form-control font-monospace @error('registration_number_format') is-invalid @enderror" value="{{ old('registration_number_format', $numbering['registration_number_format']) }}" required>
                            @error('registration_number_format') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">{sequence} harus di akhir format.</div>
                        </div>
                        <div class="col-md-4">
                            <label for="registration_number_sequence_length" class="form-label fw-semibold">Panjang Urutan</label>
                            <input id="registration_number_sequence_length" type="number" min="3" max="10" name="registration_number_sequence_length" class="form-control @error('registration_number_sequence_length') is-invalid @enderror" value="{{ old('registration_number_sequence_length', $numbering['registration_number_sequence_length']) }}" required>
                            @error('registration_number_sequence_length') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card sim-card h-100">
                    <div class="card-header fw-semibold"><i class="bi bi-receipt me-1"></i> Nomor Invoice</div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label for="invoice_number_prefix" class="form-label fw-semibold">Prefiks</label>
                            <input id="invoice_number_prefix" type="text" name="invoice_number_prefix" class="form-control @error('invoice_number_prefix') is-invalid @enderror" value="{{ old('invoice_number_prefix', $numbering['invoice_number_prefix']) }}" required>
                            @error('invoice_number_prefix') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="invoice_number_sequence_length" class="form-label fw-semibold">Panjang Urutan</label>
                            <input id="invoice_number_sequence_length" type="number" min="4" max="10" name="invoice_number_sequence_length" class="form-control @error('invoice_number_sequence_length') is-invalid @enderror" value="{{ old('invoice_number_sequence_length', $numbering['invoice_number_sequence_length']) }}" required>
                            @error('invoice_number_sequence_length') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="invoice_number_format" class="form-label fw-semibold">Format</label>
                            <input id="invoice_number_format" type="text" name="invoice_number_format" class="form-control font-monospace @error('invoice_number_format') is-invalid @enderror" value="{{ old('invoice_number_format', $numbering['invoice_number_format']) }}" required>
                            @error('invoice_number_format') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card sim-card h-100">
                    <div class="card-header fw-semibold"><i class="bi bi-credit-card me-1"></i> Nomor Pembayaran</div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label for="payment_number_prefix" class="form-label fw-semibold">Prefiks</label>
                            <input id="payment_number_prefix" type="text" name="payment_number_prefix" class="form-control @error('payment_number_prefix') is-invalid @enderror" value="{{ old('payment_number_prefix', $numbering['payment_number_prefix']) }}" required>
                            @error('payment_number_prefix') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="payment_number_sequence_length" class="form-label fw-semibold">Panjang Urutan</label>
                            <input id="payment_number_sequence_length" type="number" min="4" max="10" name="payment_number_sequence_length" class="form-control @error('payment_number_sequence_length') is-invalid @enderror" value="{{ old('payment_number_sequence_length', $numbering['payment_number_sequence_length']) }}" required>
                            @error('payment_number_sequence_length') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="payment_number_format" class="form-label fw-semibold">Format</label>
                            <input id="payment_number_format" type="text" name="payment_number_format" class="form-control font-monospace @error('payment_number_format') is-invalid @enderror" value="{{ old('payment_number_format', $numbering['payment_number_format']) }}" required>
                            @error('payment_number_format') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card sim-card h-100">
                    <div class="card-header fw-semibold"><i class="bi bi-file-earmark-text me-1"></i> Default Penomoran Administrasi Asesmen</div>
                    <div class="card-body row g-3">
                        <div class="col-md-6">
                            <label for="assessment_admin_organization_code" class="form-label fw-semibold">Kode Organisasi</label>
                            <input id="assessment_admin_organization_code" type="text" name="assessment_admin_organization_code" class="form-control @error('assessment_admin_organization_code') is-invalid @enderror" value="{{ old('assessment_admin_organization_code', $numbering['assessment_admin_organization_code']) }}" required>
                            @error('assessment_admin_organization_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="assessment_admin_sequence_length" class="form-label fw-semibold">Panjang Urutan</label>
                            <input id="assessment_admin_sequence_length" type="number" min="3" max="10" name="assessment_admin_sequence_length" class="form-control @error('assessment_admin_sequence_length') is-invalid @enderror" value="{{ old('assessment_admin_sequence_length', $numbering['assessment_admin_sequence_length']) }}" required>
                            @error('assessment_admin_sequence_length') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label for="assessment_admin_number_format" class="form-label fw-semibold">Format Default</label>
                            <input id="assessment_admin_number_format" type="text" name="assessment_admin_number_format" class="form-control font-monospace @error('assessment_admin_number_format') is-invalid @enderror" value="{{ old('assessment_admin_number_format', $numbering['assessment_admin_number_format']) }}" required>
                            @error('assessment_admin_number_format') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Dipakai saat jenis dokumen belum memiliki konfigurasi penomoran tersendiri.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Pengaturan Penomoran</button>
                <a href="{{ route('admin.application-settings.dashboard') }}" class="btn btn-outline-secondary ms-1">Kembali</a>
            </div>
        </div>
    </form>
@endsection
