@extends('layouts.app')

@section('title', 'Pembayaran')

@section('page-header')
    <x-page-header title="Pembayaran" subtitle="Verifikasi pembayaran manual, riwayat transaksi, dan bukti pembayaran.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Pembayaran'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($can['export'])
                <a href="{{ route('admin.payments.export', request()->query()) }}" class="btn btn-outline-secondary"><i class="bi bi-download me-1"></i> Ekspor CSV</a>
            @endif
            @can('create', \App\Modules\PaymentManagement\Models\Payment::class)
                <a href="{{ route('admin.payments.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Catat Pembayaran</a>
            @endcan
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold">Cari</label>
                    <input type="text" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Nomor pembayaran / invoice / asesi">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="payment_status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['payment_status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Metode</label>
                    <select name="payment_method" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($methods as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['payment_method'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Dari</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Sampai</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-12 col-md-1 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nomor Pembayaran</th>
                        <th>Invoice</th>
                        <th>Asesi</th>
                        <th>Metode</th>
                        <th>Tanggal</th>
                        <th class="text-end">Nominal</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="font-monospace small">{{ $payment->payment_number }}</td>
                            <td class="font-monospace small">{{ $payment->invoice?->invoice_number ?? '-' }}</td>
                            <td class="small">{{ $payment->applicant?->name ?? '-' }}</td>
                            <td class="small">{{ $payment->payment_method?->label() ?? '-' }}</td>
                            <td class="small">{{ $payment->payment_date?->format('d-m-Y') ?? '-' }}</td>
                            <td class="text-end">Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                            <td><span class="badge text-bg-{{ $payment->payment_status?->badgeClass() ?? 'secondary' }}">{{ $payment->payment_status?->label() ?? '-' }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('admin.payments.show', $payment) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="card-footer">{{ $payments->links() }}</div>
        @endif
    </div>
@endsection
