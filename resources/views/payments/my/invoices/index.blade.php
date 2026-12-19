@extends('layouts.app')

@section('title', 'Invoice Saya')

@section('page-header')
    <x-page-header title="Invoice Sertifikasi" subtitle="Daftar tagihan yang dapat Anda bayar.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Invoice'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('payments.my.index') }}" class="btn btn-outline-secondary"><i class="bi bi-cash-coin me-1"></i> Riwayat Pembayaran</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-12 col-md-5">
                    <label class="form-label small fw-semibold">Cari</label>
                    <input type="text" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Nomor invoice / skema / pendaftaran">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 d-flex gap-2">
                    <button class="btn btn-primary flex-fill">Filter</button>
                    <a href="{{ route('payments.my.invoices.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nomor Invoice</th>
                        <th>Asesi</th>
                        <th>Skema</th>
                        <th>Jatuh Tempo</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Terbayar</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td class="font-monospace small">{{ $invoice->invoice_number }}</td>
                            <td class="small">{{ $invoice->applicant?->name ?? '-' }}</td>
                            <td class="small">{{ $invoice->scheme?->name ?? '-' }}</td>
                            <td class="small">{{ $invoice->due_date?->format('d-m-Y') ?? '-' }}</td>
                            <td class="text-end">Rp{{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</td>
                            <td class="text-end">Rp{{ number_format((float) ($invoice->verified_amount ?? 0), 0, ',', '.') }}</td>
                            <td><span class="badge text-bg-{{ $invoice->invoice_status?->badgeClass() ?? 'secondary' }}">{{ $invoice->invoice_status?->label() ?? '-' }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('payments.my.invoices.show', $invoice) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i> Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada invoice.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($invoices->hasPages())
            <div class="card-footer">{{ $invoices->links() }}</div>
        @endif
    </div>
@endsection
