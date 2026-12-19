@extends('layouts.app')

@section('title', 'Detail Invoice '.$invoice->invoice_number)

@section('page-header')
    <x-page-header :title="'Invoice '.$invoice->invoice_number" :subtitle="'Status: '.($invoice->invoice_status?->label() ?? '-').' · Jatuh tempo '.($invoice->due_date?->format('d-m-Y') ?? '-')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Invoice', 'url' => route('payments.my.invoices.index')],
                ['label' => $invoice->invoice_number],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($can['print'])
                <a href="{{ route('admin.invoices.pdf', $invoice) }}" class="btn btn-outline-danger" target="_blank"><i class="bi bi-file-pdf me-1"></i> PDF</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold">Invoice</div>
                <div class="card-body small">
                    <dl class="row mb-0">
                        <dt class="col-4">Asesi</dt><dd class="col-8">{{ $invoice->applicant?->name ?? '-' }}</dd>
                        <dt class="col-4">Skema</dt><dd class="col-8">{{ $invoice->scheme?->name ?? '-' }}</dd>
                        <dt class="col-4">Mitra / TUK</dt><dd class="col-8">{{ $invoice->mitra?->name ?? '-' }} / {{ $invoice->tuk?->name ?? '-' }}</dd>
                        <dt class="col-4">Tanggal</dt><dd class="col-8">{{ $invoice->invoice_date?->format('d-m-Y') ?? '-' }}</dd>
                        <dt class="col-4">Jatuh Tempo</dt><dd class="col-8">{{ $invoice->due_date?->format('d-m-Y') ?? '-' }}</dd>
                        <dt class="col-4">Total</dt><dd class="col-8 fw-semibold">Rp{{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</dd>
                        <dt class="col-4">Terbayar (verified)</dt><dd class="col-8">Rp{{ number_format($invoice->verifiedAmount(), 0, ',', '.') }}</dd>
                        <dt class="col-4">Sisa</dt><dd class="col-8 fw-semibold">Rp{{ number_format($invoice->outstandingAmount(), 0, ',', '.') }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold">Item</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Deskripsi</th><th class="text-end">Subtotal</th></tr></thead>
                        <tbody>
                            @foreach ($invoice->items as $item)
                                <tr>
                                    <td>{{ $item->description }}<div class="small text-muted">{{ (float) $item->quantity }} &times; Rp{{ number_format((float) $item->unit_price, 0, ',', '.') }}</div></td>
                                    <td class="text-end">Rp{{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header fw-semibold">Informasi Pembayaran</div>
        <div class="card-body small">
            @if ($setting->bank_name || $setting->bank_account_number)
                <p class="mb-1">Transfer ke: <strong>{{ $setting->bank_name ?: '-' }}</strong> &middot; No. Rekening <strong>{{ $setting->bank_account_number ?: '-' }}</strong> &middot; a.n. {{ $setting->bank_account_name ?: '-' }}</p>
            @else
                <p class="mb-1 text-muted">Rekening tujuan belum diatur Admin LSP.</p>
            @endif
            <p class="mb-0">{{ $setting->payment_instructions ?: 'Cantumkan nomor invoice pada berita transfer.' }}</p>
        </div>
    </div>

    @if ($invoice->payments->isNotEmpty())
        <div class="card sim-card mb-3">
            <div class="card-header fw-semibold">Pembayaran untuk Invoice Ini</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Nomor</th><th>Metode</th><th class="text-end">Nominal</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($invoice->payments as $payment)
                            <tr>
                                <td class="font-monospace small">{{ $payment->payment_number }}</td>
                                <td class="small">{{ $payment->payment_method?->label() ?? '-' }}</td>
                                <td class="text-end">Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                                <td><span class="badge text-bg-{{ $payment->payment_status?->badgeClass() ?? 'secondary' }}">{{ $payment->payment_status?->label() ?? '-' }}</span></td>
                                <td class="text-end">
                                    <a href="{{ route('payments.my.show', $payment) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($invoice->invoice_status?->isPayable())
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card sim-card">
                    <div class="card-header fw-semibold">Catat Pembayaran</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('payments.my.payments.store', $invoice) }}" enctype="multipart/form-data" class="row g-3">
                            @csrf
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Metode <span class="text-danger">*</span></label>
                                <select name="payment_method" class="form-select" required>
                                    <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>Transfer Bank</option>
                                    <option value="other" @selected(old('payment_method') === 'other')>Lainnya</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Nominal (Rp) <span class="text-danger">*</span></label>
                                <input type="number" name="amount" step="0.01" min="0.01" class="form-control" value="{{ old('amount', $invoice->outstandingAmount()) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Tanggal Bayar <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date', now('Asia/Jakarta')->toDateString()) }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Bank / Kanal</label>
                                <input type="text" name="payment_channel" class="form-control" value="{{ old('payment_channel') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Referensi Transaksi</label>
                                <input type="text" name="transaction_reference" class="form-control" value="{{ old('transaction_reference') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Bukti Pembayaran</label>
                                <input type="file" name="proof" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                                <div class="form-text">Format JPG/PNG/PDF; maks. {{ (int) config('sim_serti.payment_proof_max_kb', 5120) }} KB.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Catatan</label>
                                <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                            </div>
                            <div class="col-12">
                                <button class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Pembayaran</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @if ($gatewayEnabled)
                <div class="col-lg-4">
                    <div class="card sim-card">
                        <div class="card-header fw-semibold">Bayar via Payment Gateway</div>
                        <div class="card-body small">
                            <p>Anda akan diarahkan ke penyedia gateway resmi. Status lunas hanya diperbarui melalui webhook terverifikasi.</p>
                            <form method="POST" action="{{ route('payments.my.gateway.initiate', $invoice) }}">
                                @csrf
                                <button class="btn btn-outline-primary w-100"><i class="bi bi-credit-card me-1"></i> Bayar via Gateway</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @else
        <div class="alert alert-secondary small">Invoice ini tidak dapat dibayar pada status {{ $invoice->invoice_status?->label() ?? '-' }}.</div>
    @endif
@endsection
