@extends('layouts.app')

@section('title', 'Riwayat Pembayaran')

@section('page-header')
    <x-page-header title="Riwayat Pembayaran" subtitle="Semua pembayaran yang tercatat untuk invoice Anda.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Pembayaran Saya'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('payments.my.invoices.index') }}" class="btn btn-outline-secondary"><i class="bi bi-receipt me-1"></i> Invoice Saya</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="card sim-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nomor Pembayaran</th>
                        <th>Invoice</th>
                        <th>Tanggal</th>
                        <th>Metode</th>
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
                            <td class="small">{{ $payment->payment_date?->format('d-m-Y') ?? '-' }}</td>
                            <td class="small">{{ $payment->payment_method?->label() ?? '-' }}</td>
                            <td class="text-end">Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                            <td><span class="badge text-bg-{{ $payment->payment_status?->badgeClass() ?? 'secondary' }}">{{ $payment->payment_status?->label() ?? '-' }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('payments.my.show', $payment) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i> Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="card-footer">{{ $payments->links() }}</div>
        @endif
    </div>
@endsection
