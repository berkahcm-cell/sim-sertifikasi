@extends('layouts.app')

@section('title', 'Catat Pembayaran')

@section('page-header')
    <x-page-header title="Catat Pembayaran Manual" subtitle="Pembayaran tunai hanya untuk Admin LSP/Superadmin. Status pending tidak menghitung invoice lunas sampai diverifikasi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pembayaran', 'url' => route('admin.payments.index')],
                ['label' => 'Catat'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="card sim-card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.payments.store') }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                <div class="col-12">
                    <label class="form-label fw-semibold">Invoice <span class="text-danger">*</span></label>
                    <select name="invoice_id" class="form-select @error('invoice_id') is-invalid @enderror" required>
                        <option value="">Pilih invoice</option>
                        @foreach ($invoices as $invoice)
                            <option value="{{ $invoice->id }}" @selected((string) old('invoice_id', $selectedInvoiceId) === (string) $invoice->id)>
                                {{ $invoice->invoice_number }} &mdash; {{ $invoice->applicant?->name }} &mdash; Total Rp{{ number_format((float) $invoice->total_amount, 0, ',', '.') }} &mdash; {{ $invoice->invoice_status?->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('invoice_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Metode <span class="text-danger">*</span></label>
                    <select name="payment_method" class="form-select" required>
                        @foreach ($methods as $value => $label)
                            <option value="{{ $value }}" @selected(old('payment_method') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Nominal (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="amount" step="0.01" min="0.01" class="form-control" value="{{ old('amount') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Tanggal Bayar <span class="text-danger">*</span></label>
                    <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date', now('Asia/Jakarta')->toDateString()) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Kanal / Bank</label>
                    <input type="text" name="payment_channel" class="form-control" value="{{ old('payment_channel') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Referensi Transaksi</label>
                    <input type="text" name="transaction_reference" class="form-control" value="{{ old('transaction_reference') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Bukti Pembayaran (opsional)</label>
                    <input type="file" name="proof" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Catatan</label>
                    <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Pembayaran</button>
                    <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
