@extends('layouts.app')

@section('title', 'Pengaturan Pembayaran')

@section('page-header')
    <x-page-header title="Pengaturan Pembayaran" subtitle="Rekening tujuan, jatuh tempo invoice, kebijakan tunai/sebagian, dan status konfigurasi payment gateway.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Pengaturan Pembayaran'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        Rekening resmi LSP belum diberikan; nilai di bawah adalah placeholder yang dapat diubah Admin LSP.
        Payment gateway: <strong>{{ $gatewayConfigured ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}</strong> (driver: {{ $gatewayProvider }}).
        Integrasi gateway bersifat opsional dan tidak pernah menandai lunas dari browser redirect.
    </div>

    <div class="card sim-card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.payment-settings.update') }}" class="row g-3">
                @csrf
                @method('PUT')

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Nama Bank</label>
                    <input type="text" name="bank_name" class="form-control @error('bank_name') is-invalid @enderror" value="{{ old('bank_name', $setting->bank_name) }}" @disabled(! $canUpdate)>
                    @error('bank_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Nama Pemilik Rekening</label>
                    <input type="text" name="bank_account_name" class="form-control" value="{{ old('bank_account_name', $setting->bank_account_name) }}" @disabled(! $canUpdate)>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Nomor Rekening</label>
                    <input type="text" name="bank_account_number" class="form-control" value="{{ old('bank_account_number', $setting->bank_account_number) }}" @disabled(! $canUpdate)>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Jatuh Tempo Default (hari)</label>
                    <input type="number" name="due_days" min="0" max="365" class="form-control @error('due_days') is-invalid @enderror" value="{{ old('due_days', $setting->due_days) }}" @disabled(! $canUpdate)>
                    @error('due_days') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Minimum Pembayaran Sebagian (Rp)</label>
                    <input type="number" name="partial_minimum" min="0" step="0.01" class="form-control" value="{{ old('partial_minimum', (float) $setting->partial_minimum) }}" @disabled(! $canUpdate)>
                </div>
                <div class="col-md-4 d-flex align-items-end gap-4">
                    <div class="form-check">
                        <input type="hidden" name="allow_cash" value="0">
                        <input class="form-check-input" type="checkbox" name="allow_cash" value="1" id="allow_cash" @checked(old('allow_cash', $setting->allow_cash)) @disabled(! $canUpdate)>
                        <label class="form-check-label" for="allow_cash">Aktifkan pembayaran tunai</label>
                    </div>
                    <div class="form-check">
                        <input type="hidden" name="allow_partial" value="0">
                        <input class="form-check-input" type="checkbox" name="allow_partial" value="1" id="allow_partial" @checked(old('allow_partial', $setting->allow_partial)) @disabled(! $canUpdate)>
                        <label class="form-check-label" for="allow_partial">Aktifkan pembayaran sebagian</label>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">Instruksi Pembayaran</label>
                    <textarea name="payment_instructions" rows="3" class="form-control" @disabled(! $canUpdate)>{{ old('payment_instructions', $setting->payment_instructions) }}</textarea>
                </div>

                @if ($canUpdate)
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Pengaturan</button>
                    </div>
                @endif
            </form>
        </div>
    </div>
@endsection
