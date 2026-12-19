@extends('layouts.app')

@section('title', 'Edit Invoice Draf')

@section('page-header')
    <x-page-header :title="'Edit Invoice '.$invoice->invoice_number" :subtitle="'Hanya invoice draf yang dapat diubah. Total saat ini Rp'.number_format((float) $invoice->total_amount, 0, ',', '.').'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Invoice', 'url' => route('admin.invoices.index')],
                ['label' => $invoice->invoice_number, 'url' => route('admin.invoices.show', $invoice)],
                ['label' => 'Edit'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="card sim-card mb-3">
        <div class="card-header fw-semibold">Item Snapshot</div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th>Deskripsi</th><th class="text-end">Qty</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
                <tbody>
                    @foreach ($invoice->items as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td class="text-end">{{ (float) $item->quantity }}</td>
                            <td class="text-end">Rp{{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                            <td class="text-end">Rp{{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.invoices.update', $invoice) }}" class="row g-3">
                @csrf
                @method('PUT')
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Tanggal Invoice</label>
                    <input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date', $invoice->invoice_date?->toDateString()) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Jatuh Tempo</label>
                    <input type="date" name="due_date" class="form-control" value="{{ old('due_date', $invoice->due_date?->toDateString()) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Diskon (Rp)</label>
                    <input type="number" name="discount_amount" min="0" step="0.01" class="form-control" value="{{ old('discount_amount', (float) $invoice->discount_amount) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Biaya Tambahan (Rp)</label>
                    <input type="number" name="additional_fee" min="0" step="0.01" class="form-control" value="{{ old('additional_fee', (float) $invoice->additional_fee) }}">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Catatan</label>
                    <textarea name="notes" rows="2" class="form-control">{{ old('notes', $invoice->notes) }}</textarea>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
                    <a href="{{ route('admin.invoices.show', $invoice) }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
