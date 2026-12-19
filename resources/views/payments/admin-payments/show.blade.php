@extends('layouts.app')

@section('title', 'Detail Pembayaran '.$payment->payment_number)

@section('page-header')
    <x-page-header :title="'Pembayaran '.$payment->payment_number" :subtitle="'Status: '.($payment->payment_status?->label() ?? '-')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pembayaran', 'url' => route('admin.payments.index')],
                ['label' => $payment->payment_number],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($can['print'])
                <a href="{{ route('admin.payments.receipt', $payment) }}" class="btn btn-outline-secondary" target="_blank"><i class="bi bi-printer me-1"></i> Cetak</a>
                <a href="{{ route('admin.payments.receipt.pdf', $payment) }}" class="btn btn-outline-danger" target="_blank"><i class="bi bi-file-pdf me-1"></i> PDF</a>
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
                                <a href="{{ route('admin.invoices.show', $payment->invoice) }}" class="font-monospace">{{ $payment->invoice->invoice_number }}</a>
                            @else
                                -
                            @endif
                        </dd>
                        <dt class="col-4">Asesi</dt><dd class="col-8">{{ $payment->applicant?->name ?? '-' }}</dd>
                        <dt class="col-4">Nominal</dt><dd class="col-8 fw-semibold">Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}</dd>
                        <dt class="col-4">Metode</dt><dd class="col-8">{{ $payment->payment_method?->label() ?? '-' }}</dd>
                        <dt class="col-4">Kanal</dt><dd class="col-8">{{ $payment->payment_channel ?: '-' }}</dd>
                        <dt class="col-4">Referensi</dt><dd class="col-8">{{ $payment->transaction_reference ?: '-' }}</dd>
                        <dt class="col-4">Tanggal Bayar</dt><dd class="col-8">{{ $payment->payment_date?->format('d-m-Y') ?? '-' }}</dd>
                        <dt class="col-4">Diverifikasi Oleh</dt><dd class="col-8">{{ $payment->verifier?->name ?? '-' }}</dd>
                        <dt class="col-4">Waktu Verifikasi</dt><dd class="col-8">{{ $payment->verified_at?->format('d-m-Y H:i') ?? '-' }}</dd>
                        @if ($payment->rejection_reason)
                            <dt class="col-4">Alasan Penolakan</dt><dd class="col-8 text-danger">{{ $payment->rejection_reason }}</dd>
                        @endif
                        <dt class="col-4">Catatan</dt><dd class="col-8">{{ $payment->notes ?: '-' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold">Bukti Pembayaran</div>
                <div class="card-body">
                    @forelse ($payment->proofs as $proof)
                        <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                            <div>
                                <div class="fw-semibold">{{ $proof->original_filename }}</div>
                                <div class="text-muted">{{ number_format($proof->file_size / 1024, 1) }} KB &middot; {{ $proof->mime_type }}</div>
                            </div>
                            <a href="{{ route('admin.payments.proof.download', [$payment, $proof]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                        </div>
                    @empty
                        <div class="text-muted small">Belum ada bukti pembayaran.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @if ($can['start_review'] || $can['verify'] || $can['reject'])
        <div class="card sim-card mb-3">
            <div class="card-header fw-semibold">Tindakan Verifikasi</div>
            <div class="card-body d-flex flex-wrap gap-2">
                @if ($can['start_review'])
                    <form method="POST" action="{{ route('admin.payments.review.start', $payment) }}">
                        @csrf
                        <button class="btn btn-info"><i class="bi bi-hourglass-split me-1"></i> Mulai Review</button>
                    </form>
                @endif
                @if ($can['verify'])
                    <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" class="d-flex gap-2 align-items-center">
                        @csrf
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Catatan verifikasi (opsional)">
                        <button class="btn btn-success"><i class="bi bi-check2-circle me-1"></i> Verifikasi</button>
                    </form>
                @endif
                @if ($can['reject'])
                    <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="d-flex gap-2 align-items-center">
                        @csrf
                        <input type="text" name="rejection_reason" class="form-control form-control-sm" placeholder="Alasan penolakan (wajib)" minlength="5" required>
                        <button class="btn btn-danger"><i class="bi bi-x-circle me-1"></i> Tolak</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    @if ($can['cancel'] || $can['refund'])
        <div class="card sim-card mb-3 border-danger">
            <div class="card-header text-danger fw-semibold">Pembatalan / Pengembalian Dana</div>
            <div class="card-body d-flex flex-wrap gap-3">
                @if ($can['cancel'])
                    <form method="POST" action="{{ route('admin.payments.cancel', $payment) }}" class="d-flex gap-2 align-items-center">
                        @csrf
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Alasan pembatalan (min. 5 karakter)" minlength="5" required>
                        <button class="btn btn-outline-danger">Batalkan</button>
                    </form>
                @endif
                @if ($can['refund'])
                    <form method="POST" action="{{ route('admin.payments.refund', $payment) }}" class="d-flex gap-2 align-items-center">
                        @csrf
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Alasan pengembalian dana" minlength="5" required>
                        <button class="btn btn-outline-primary">Catat Refund</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    @if ($payment->gatewayTransactions->isNotEmpty())
        <div class="card sim-card mb-3">
            <div class="card-header fw-semibold">Transaksi Payment Gateway</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Provider</th><th>Transaction ID</th><th>Status Provider</th><th>Diproses</th></tr></thead>
                    <tbody>
                        @foreach ($payment->gatewayTransactions as $tx)
                            <tr>
                                <td>{{ $tx->provider }}</td>
                                <td class="font-monospace small">{{ $tx->provider_transaction_id }}</td>
                                <td>{{ $tx->provider_status ?? '-' }}</td>
                                <td class="small">{{ $tx->processed_at?->format('d-m-Y H:i') ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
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
                        @if ($history->previous_status || $history->new_status)
                            <span class="text-muted">({{ $history->previous_status?->value ?? '-' }} &rarr; {{ $history->new_status?->value ?? '-' }})</span>
                        @endif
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
