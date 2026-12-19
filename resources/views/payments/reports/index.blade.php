@extends('layouts.app')

@section('title', 'Laporan Keuangan')

@section('page-header')
    <x-page-header title="Dashboard & Laporan Keuangan" subtitle="Angka dihitung dari data invoice dan pembayaran PostgreSQL; hanya pembayaran terverifikasi yang dihitung sebagai penerimaan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Laporan Keuangan'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($can['export'])
                <a href="{{ route('admin.finance.export', request()->query()) }}" class="btn btn-outline-secondary"><i class="bi bi-download me-1"></i> Ekspor CSV</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Dari</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Sampai</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Skema</label>
                    <select name="scheme_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($schemes as $scheme)
                            <option value="{{ $scheme->id }}" @selected(($filters['scheme_id'] ?? '') == $scheme->id)>{{ $scheme->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Mitra</label>
                    <select name="mitra_id" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($mitras as $mitra)
                            <option value="{{ $mitra->id }}" @selected(($filters['mitra_id'] ?? '') == $mitra->id)>{{ $mitra->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Status Pembayaran</label>
                    <select name="payment_status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($paymentStatuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['payment_status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill">Filter</button>
                    <a href="{{ route('admin.finance.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach ([
            ['label' => 'Total Ditagihkan', 'value' => 'Rp'.number_format($dashboard['invoiced'], 0, ',', '.'), 'icon' => 'bi-receipt', 'color' => 'primary'],
            ['label' => 'Penerimaan Terverifikasi', 'value' => 'Rp'.number_format($dashboard['collected'], 0, ',', '.'), 'icon' => 'bi-cash-stack', 'color' => 'success'],
            ['label' => 'Menunggu Verifikasi', 'value' => 'Rp'.number_format($dashboard['pending'], 0, ',', '.'), 'icon' => 'bi-hourglass-split', 'color' => 'warning'],
            ['label' => 'Dikembalikan (Refund)', 'value' => 'Rp'.number_format($dashboard['refunded'], 0, ',', '.'), 'icon' => 'bi-arrow-counterclockwise', 'color' => 'secondary'],
            ['label' => 'Sisa Tagihan', 'value' => 'Rp'.number_format($dashboard['outstanding'], 0, ',', '.'), 'icon' => 'bi-exclamation-circle', 'color' => 'danger'],
            ['label' => 'Jatuh Tempo <= 7 Hari', 'value' => $dashboard['due_soon'], 'icon' => 'bi-calendar-event', 'color' => 'info'],
        ] as $stat)
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card sim-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="text-muted small">{{ $stat['label'] }}</div>
                                <div class="fs-5 fw-semibold">{{ $stat['value'] }}</div>
                            </div>
                            <i class="bi {{ $stat['icon'] }} fs-4 text-{{ $stat['color'] }}"></i>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold">Penerimaan Terverifikasi per Bulan</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Periode</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                            @forelse ($dashboard['monthly_collected'] as $row)
                                <tr><td>{{ $row['period'] }}</td><td class="text-end">Rp{{ number_format($row['total'], 0, ',', '.') }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="text-muted text-center">Belum ada penerimaan terverifikasi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold">Ringkasan Status</div>
                <div class="card-body small">
                    <div class="mb-2">
                        <strong>Invoice:</strong>
                        @forelse ($dashboard['invoice_status_counts'] as $status => $count)
                            <span class="badge text-bg-light me-1">{{ $status }}: {{ $count }}</span>
                        @empty
                            <span class="text-muted">-</span>
                        @endforelse
                    </div>
                    <div class="mb-2">
                        <strong>Pembayaran:</strong>
                        @forelse ($dashboard['payment_status_counts'] as $status => $count)
                            <span class="badge text-bg-light me-1">{{ $status }}: {{ $count }}</span>
                        @empty
                            <span class="text-muted">-</span>
                        @endforelse
                    </div>
                    <div>
                        <strong>Metode:</strong>
                        @forelse ($dashboard['payment_method_counts'] as $method => $count)
                            <span class="badge text-bg-light me-1">{{ $method }}: {{ $count }}</span>
                        @empty
                            <span class="text-muted">-</span>
                        @endforelse
                    </div>
                    <div class="mt-2 text-muted">
                        Total invoice: {{ $dashboard['total_invoices'] }} &middot;
                        Total pembayaran: {{ $dashboard['total_payments'] }} &middot;
                        Terverifikasi: {{ $dashboard['verified_payments'] }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header fw-semibold">Pembayaran Terbaru (maks. 100 baris)</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead><tr><th>Nomor</th><th>Invoice</th><th>Asesi</th><th>Tgl</th><th>Metode</th><th class="text-end">Nominal</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="font-monospace small">{{ $payment->payment_number }}</td>
                            <td class="font-monospace small">{{ $payment->invoice?->invoice_number ?? '-' }}</td>
                            <td class="small">{{ $payment->applicant?->name ?? '-' }}</td>
                            <td class="small">{{ $payment->payment_date?->format('d-m-Y') ?? '-' }}</td>
                            <td class="small">{{ $payment->payment_method?->label() ?? '-' }}</td>
                            <td class="text-end">Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                            <td><span class="badge text-bg-{{ $payment->payment_status?->badgeClass() ?? 'secondary' }}">{{ $payment->payment_status?->label() ?? '-' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-3">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header fw-semibold">Invoice Terbaru (maks. 100 baris)</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead><tr><th>Nomor Invoice</th><th>Asesi</th><th>Skema</th><th>Jatuh Tempo</th><th class="text-end">Total</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td class="font-monospace small">{{ $invoice->invoice_number }}</td>
                            <td class="small">{{ $invoice->applicant?->name ?? '-' }}</td>
                            <td class="small">{{ $invoice->scheme?->name ?? '-' }}</td>
                            <td class="small">{{ $invoice->due_date?->format('d-m-Y') ?? '-' }}</td>
                            <td class="text-end">Rp{{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</td>
                            <td><span class="badge text-bg-{{ $invoice->invoice_status?->badgeClass() ?? 'secondary' }}">{{ $invoice->invoice_status?->label() ?? '-' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
