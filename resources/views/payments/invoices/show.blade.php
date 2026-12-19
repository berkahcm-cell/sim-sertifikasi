@extends('layouts.app')

@section('title', 'Detail Invoice '.$invoice->invoice_number)

@section('page-header')
    <x-page-header :title="'Invoice '.$invoice->invoice_number" :subtitle="'Status: '.($invoice->invoice_status?->label() ?? '-')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Invoice', 'url' => route('admin.invoices.index')],
                ['label' => $invoice->invoice_number],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($can['print'])
                <a href="{{ route('admin.invoices.print', $invoice) }}" class="btn btn-outline-secondary" target="_blank"><i class="bi bi-printer me-1"></i> Cetak</a>
                <a href="{{ route('admin.invoices.pdf', $invoice) }}" class="btn btn-outline-danger" target="_blank"><i class="bi bi-file-pdf me-1"></i> PDF</a>
            @endif
            @if ($can['issue'])
                <form method="POST" action="{{ route('admin.invoices.issue', $invoice) }}" class="d-inline">
                    @csrf
                    <button class="btn btn-success"><i class="bi bi-send me-1"></i> Terbitkan</button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold">Informasi Invoice</div>
                <div class="card-body small">
                    <dl class="row mb-0">
                        <dt class="col-4">Asesi</dt><dd class="col-8">{{ $invoice->applicant?->name ?? '-' }}</dd>
                        <dt class="col-4">Pendaftaran</dt><dd class="col-8 font-monospace">{{ $invoice->registration?->registration_number ?? '-' }}</dd>
                        <dt class="col-4">Skema</dt><dd class="col-8">{{ $invoice->scheme?->name ?? '-' }}</dd>
                        <dt class="col-4">Mitra / TUK</dt><dd class="col-8">{{ $invoice->mitra?->name ?? '-' }} / {{ $invoice->tuk?->name ?? '-' }}</dd>
                        <dt class="col-4">Tanggal Invoice</dt><dd class="col-8">{{ $invoice->invoice_date?->format('d-m-Y') ?? '-' }}</dd>
                        <dt class="col-4">Jatuh Tempo</dt><dd class="col-8">{{ $invoice->due_date?->format('d-m-Y') ?? '-' }}</dd>
                        <dt class="col-4">Subtotal</dt><dd class="col-8">Rp{{ number_format((float) $invoice->subtotal, 0, ',', '.') }}</dd>
                        <dt class="col-4">Diskon</dt><dd class="col-8">Rp{{ number_format((float) $invoice->discount_amount, 0, ',', '.') }}</dd>
                        <dt class="col-4">Biaya Tambahan</dt><dd class="col-8">Rp{{ number_format((float) $invoice->additional_fee, 0, ',', '.') }}</dd>
                        <dt class="col-4">Total</dt><dd class="col-8 fw-semibold">Rp{{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</dd>
                        <dt class="col-4">Terbayar (verified)</dt><dd class="col-8">Rp{{ number_format($invoice->verifiedAmount(), 0, ',', '.') }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold">Item Snapshot</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Deskripsi</th><th class="text-end">Subtotal</th></tr></thead>
                        <tbody>
                            @forelse ($invoice->items as $item)
                                <tr>
                                    <td>
                                        <div>{{ $item->description }}</div>
                                        <div class="small text-muted">{{ (float) $item->quantity }} &times; Rp{{ number_format((float) $item->unit_price, 0, ',', '.') }}</div>
                                    </td>
                                    <td class="text-end">Rp{{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-muted text-center">Belum ada item.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold">Pembayaran Invoice</span>
            @if ($can['create_payment'] && $invoice->invoice_status?->isPayable())
                <a href="{{ route('admin.payments.create', ['invoice_id' => $invoice->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-cash-coin me-1"></i> Catat Pembayaran</a>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead><tr><th>Nomor</th><th>Metode</th><th class="text-end">Nominal</th><th>Status</th><th>Tanggal</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($invoice->payments as $payment)
                        <tr>
                            <td class="font-monospace small">{{ $payment->payment_number }}</td>
                            <td class="small">{{ $payment->payment_method?->label() ?? '-' }}</td>
                            <td class="text-end">Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                            <td><span class="badge text-bg-{{ $payment->payment_status?->badgeClass() ?? 'secondary' }}">{{ $payment->payment_status?->label() ?? '-' }}</span></td>
                            <td class="small">{{ $payment->payment_date?->format('d-m-Y') ?? '-' }}</td>
                            <td class="text-end">
                                <a href="{{ route('admin.payments.show', $payment) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">Belum ada pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($can['history'])
        <div class="card sim-card mb-3">
            <div class="card-header fw-semibold">Riwayat Invoice</div>
            <div class="card-body">
                <ul class="list-group list-group-flush small">
                    @forelse ($invoice->histories as $history)
                        <li class="list-group-item px-0">
                            <span class="fw-semibold">{{ $history->action }}</span>
                            @if ($history->previous_status || $history->new_status)
                                <span class="text-muted">({{ $history->previous_status ?? '-' }} &rarr; {{ $history->new_status ?? '-' }})</span>
                            @endif
                            <span class="text-muted">&middot; {{ $history->performed_at?->format('d-m-Y H:i') }} &middot; {{ $history->actor?->name ?? 'Sistem' }}</span>
                            @if ($history->notes)<div class="text-muted">{{ $history->notes }}</div>@endif
                        </li>
                    @empty
                        <li class="list-group-item px-0 text-muted">Belum ada riwayat.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endif

    @if ($can['cancel'])
        <div class="card sim-card border-danger">
            <div class="card-header text-danger fw-semibold">Batalkan Invoice</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.invoices.cancel', $invoice) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-9">
                        <label class="form-label small fw-semibold">Alasan Pembatalan</label>
                        <input type="text" name="cancel_reason" class="form-control" minlength="5" required>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-outline-danger w-100"><i class="bi bi-x-circle me-1"></i> Batalkan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
