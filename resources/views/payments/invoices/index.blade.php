@extends('layouts.app')

@section('title', 'Invoice Sertifikasi')

@section('page-header')
    <x-page-header title="Invoice Sertifikasi" subtitle="Tagihan sertifikasi dengan snapshot tarif dan nomor unik.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Invoice'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($can['export'])
                <a href="{{ route('admin.invoices.export', request()->query()) }}" class="btn btn-outline-secondary"><i class="bi bi-download me-1"></i> Ekspor CSV</a>
            @endif
            @if ($can['create'])
                <a href="{{ route('admin.invoices.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Buat Invoice</a>
            @endif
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
                    <input type="text" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Nomor invoice / asesi / pendaftaran">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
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
                    <label class="form-label small fw-semibold">Dari</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold">Sampai</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill">Filter</button>
                    <a href="{{ route('admin.invoices.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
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
                        <th>Skema / Mitra</th>
                        <th>Tanggal</th>
                        <th>Jatuh Tempo</th>
                        <th class="text-end">Total</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $invoice)
                        <tr>
                            <td class="font-monospace small">{{ $invoice->invoice_number }}</td>
                            <td class="small">{{ $invoice->applicant?->name ?? '-' }}</td>
                            <td class="small">
                                <div>{{ $invoice->scheme?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $invoice->mitra?->name ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $invoice->invoice_date?->format('d-m-Y') ?? '-' }}</td>
                            <td class="small">{{ $invoice->due_date?->format('d-m-Y') ?? '-' }}</td>
                            <td class="text-end">Rp{{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge text-bg-{{ $invoice->invoice_status?->badgeClass() ?? 'secondary' }}">
                                    {{ $invoice->invoice_status?->label() ?? '-' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.invoices.show', $invoice) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                                @can('print', $invoice)
                                    <a href="{{ route('admin.invoices.pdf', $invoice) }}" class="btn btn-sm btn-outline-secondary" target="_blank"><i class="bi bi-file-pdf"></i></a>
                                @endcan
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
