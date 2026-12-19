@extends('layouts.app')

@section('title', 'Detail Pembayaran '.$payment->payment_number)

@section('page-header')
    <x-page-header :title="'Pembayaran '.$payment->payment_number" :subtitle="'Status: '.($payment->payment_status?->label() ?? '-')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pembayaran Saya', 'url' => route('payments.my.index')],
                ['label' => $payment->payment_number],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($can['print'])
                <a href="{{ route('payments.my.receipt.pdf', $payment) }}" class="btn btn-outline-danger" target="_blank"><i class="bi bi-file-pdf me-1"></i> Bukti PDF</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold">Informasi Pembayaran</div>
                <div class="card-body small">
                    <dl class="row mb-0">
                        <dt class="col-4">Invoice</dt>
                        <dd class="col-8">
                            @if ($payment->invoice)
                                <a href="{{ route('payments.my.invoices.show', $payment->invoice) }}" class="font-monospace">{{ $payment->invoice->invoice_number }}</a>
                            @else
                                -
                            @endif
                        </dd>
                        <dt class="col-4">Nominal</dt><dd class="col-8 fw-semibold">Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}</dd>
                        <dt class="col-4">Metode</dt><dd class="col-8">{{ $payment->payment_method?->label() ?? '-' }}</dd>
                        <dt class="col-4">Kanal</dt><dd class="col-8">{{ $payment->payment_channel ?: '-' }}</dd>
                        <dt class="col-4">Referensi</dt><dd class="col-8">{{ $payment->transaction_reference ?: '-' }}</dd>
                        <dt class="col-4">Tanggal Bayar</dt><dd class="col-8">{{ $payment->payment_date?->format('d-m-Y') ?? '-' }}</dd>
                        <dt class="col-4">Diverifikasi</dt><dd class="col-8">{{ $payment->verified_at?->format('d-m-Y H:i') ?? 'Belum diverifikasi' }}</dd>
                        @if ($payment->rejection_reason)
                            <dt class="col-4">Alasan Penolakan</dt><dd class="col-8 text-danger">{{ $payment->rejection_reason }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold">Instruksi Pembayaran</div>
                <div class="card-body small">
                    @if ($setting->bank_name || $setting->bank_account_number)
                        <p class="mb-1">Bank: <strong>{{ $setting->bank_name ?: '-' }}</strong></p>
                        <p class="mb-1">No. Rekening: <strong>{{ $setting->bank_account_number ?: '-' }}</strong></p>
                        <p class="mb-1">Atas Nama: {{ $setting->bank_account_name ?: '-' }}</p>
                    @else
                        <p class="text-muted">Rekening tujuan belum diatur.</p>
                    @endif
                    <p class="mb-0">{{ $setting->payment_instructions ?: 'Cantumkan nomor invoice pada berita transfer.' }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header fw-semibold">Bukti Pembayaran</div>
        <div class="card-body">
            @forelse ($payment->proofs as $proof)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                    <div>
                        <div class="fw-semibold">{{ $proof->original_filename }}</div>
                        <div class="text-muted">{{ number_format($proof->file_size / 1024, 1) }} KB &middot; {{ $proof->mime_type }}</div>
                    </div>
                    <a href="{{ route('payments.my.proof.download', [$payment, $proof]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                </div>
            @empty
                <div class="text-muted small">Belum ada bukti pembayaran.</div>
            @endforelse

            @if ($can['upload_proof'])
                <form method="POST" action="{{ route('payments.my.proof.upload', $payment) }}" enctype="multipart/form-data" class="row g-2 align-items-end mt-3">
                    @csrf
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Unggah Bukti Pembayaran (JPG/PNG/PDF)</label>
                        <input type="file" name="proof" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    <div class="col-md-4">
                        <button class="btn btn-primary w-100"><i class="bi bi-upload me-1"></i> Unggah</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    @if ($can['submit'])
        <div class="card sim-card mb-3">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div class="small">Ajukan pembayaran ini untuk diverifikasi Admin LSP. Pastikan bukti pembayaran sudah diunggah.</div>
                <form method="POST" action="{{ route('payments.my.submit', $payment) }}">
                    @csrf
                    <button class="btn btn-success"><i class="bi bi-send me-1"></i> Ajukan Verifikasi</button>
                </form>
            </div>
        </div>
    @endif

    <div class="card sim-card">
        <div class="card-header fw-semibold">Riwayat Transaksi</div>
        <div class="card-body">
            <ul class="list-group list-group-flush small">
                @forelse ($payment->histories as $history)
                    <li class="list-group-item px-0">
                        <span class="fw-semibold">{{ $history->action }}</span>
                        <span class="text-muted">&middot; {{ $history->performed_at?->format('d-m-Y H:i') }}</span>
                        @if ($history->notes)<div class="text-muted">{{ $history->notes }}</div>@endif
                    </li>
                @empty
                    <li class="list-group-item px-0 text-muted">Belum ada riwayat.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
