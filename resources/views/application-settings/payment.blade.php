@extends('layouts.app')

@section('title', 'Pengaturan Pembayaran')

@section('page-header')
    <x-page-header title="Pengaturan Pembayaran" subtitle="Rekening tujuan, jatuh tempo invoice, kebijakan tunai/sebagian, dan status payment gateway. Terintegrasi dengan modul keuangan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pengaturan Aplikasi', 'url' => route('admin.application-settings.dashboard')],
                ['label' => 'Pembayaran'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('application-settings._nav')
    @include('components.flash')

    <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        Nilai di bawah adalah pengaturan pembayaran LSP yang sama dengan menu Pengaturan Pembayaran pada modul Keuangan.
        Payment gateway: <strong>{{ $gatewayConfigured ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}</strong> (provider: {{ $gatewayProvider }}).
    </div>

    <div class="card sim-card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.application-settings.payment.update') }}" class="row g-3">
                @csrf
                @method('PUT')

                <div class="col-md-4">
                    <label for="bank_name" class="form-label fw-semibold">Nama Bank</label>
                    <input id="bank_name" type="text" name="bank_name" class="form-control @error('bank_name') is-invalid @enderror" value="{{ old('bank_name', $setting->bank_name) }}">
                    @error('bank_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="bank_account_name" class="form-label fw-semibold">Nama Pemilik Rekening</label>
                    <input id="bank_account_name" type="text" name="bank_account_name" class="form-control" value="{{ old('bank_account_name', $setting->bank_account_name) }}">
                </div>
                <div class="col-md-4">
                    <label for="bank_account_number" class="form-label fw-semibold">Nomor Rekening</label>
                    <input id="bank_account_number" type="text" name="bank_account_number" class="form-control" value="{{ old('bank_account_number', $setting->bank_account_number) }}">
                </div>

                <div class="col-md-4">
                    <label for="due_days" class="form-label fw-semibold">Jatuh Tempo Default (hari)</label>
                    <input id="due_days" type="number" name="due_days" min="0" max="365" required class="form-control @error('due_days') is-invalid @enderror" value="{{ old('due_days', $setting->due_days) }}">
                    @error('due_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="partial_minimum" class="form-label fw-semibold">Minimum Pembayaran Sebagian (Rp)</label>
                    <input id="partial_minimum" type="number" name="partial_minimum" min="0" step="0.01" class="form-control @error('partial_minimum') is-invalid @enderror" value="{{ old('partial_minimum', (float) $setting->partial_minimum) }}">
                    @error('partial_minimum') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 d-flex align-items-end gap-4">
                    <div class="form-check">
                        <input type="hidden" name="allow_cash" value="0">
                        <input class="form-check-input" type="checkbox" name="allow_cash" value="1" id="allow_cash" @checked(old('allow_cash', $setting->allow_cash))>
                        <label class="form-check-label" for="allow_cash">Pembayaran tunai</label>
                    </div>
                    <div class="form-check">
                        <input type="hidden" name="allow_partial" value="0">
                        <input class="form-check-input" type="checkbox" name="allow_partial" value="1" id="allow_partial" @checked(old('allow_partial', $setting->allow_partial))>
                        <label class="form-check-label" for="allow_partial">Pembayaran sebagian</label>
                    </div>
                </div>

                <div class="col-12">
                    <label for="payment_instructions" class="form-label fw-semibold">Instruksi Pembayaran</label>
                    <textarea id="payment_instructions" name="payment_instructions" rows="3" class="form-control @error('payment_instructions') is-invalid @enderror">{{ old('payment_instructions', $setting->payment_instructions) }}</textarea>
                    @error('payment_instructions') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Pengaturan Pembayaran</button>
                    <a href="{{ route('admin.application-settings.dashboard') }}" class="btn btn-outline-secondary ms-1">Kembali</a>
                </div>
            </form>
        </div>
    </div>
@endsection
