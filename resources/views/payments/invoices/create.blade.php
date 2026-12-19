@extends('layouts.app')

@section('title', 'Buat Invoice')

@section('page-header')
    <x-page-header title="Buat Invoice Draf" subtitle="Pilih pendaftaran dan tanggal; item tarif diambil dari tarif efektif skema/Mitra dan disimpan sebagai snapshot.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Invoice', 'url' => route('admin.invoices.index')],
                ['label' => 'Buat'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="card sim-card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.invoices.store') }}" class="row g-3">
                @csrf
                <div class="col-12">
                    <label class="form-label fw-semibold">Pendaftaran <span class="text-danger">*</span></label>
                    <select name="registration_id" class="form-select @error('registration_id') is-invalid @enderror" required>
                        <option value="">Pilih pendaftaran</option>
                        @foreach ($registrations as $registration)
                            <option value="{{ $registration->id }}" @selected((string) old('registration_id', $selectedRegistrationId) === (string) $registration->id)>
                                {{ $registration->registration_number }} &mdash; {{ $registration->applicant?->name }} &mdash; {{ $registration->scheme?->name }} ({{ $registration->status?->label() }})
                            </option>
                        @endforeach
                    </select>
                    @error('registration_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Tanggal Invoice <span class="text-danger">*</span></label>
                    <input type="date" name="invoice_date" class="form-control" value="{{ old('invoice_date', now('Asia/Jakarta')->toDateString()) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Jatuh Tempo <span class="text-danger">*</span></label>
                    <input type="date" name="due_date" class="form-control" value="{{ old('due_date', now('Asia/Jakarta')->addDays((int) config('sim_serti.invoice_default_due_days', 7))->toDateString()) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Diskon (Rp)</label>
                    <input type="number" name="discount_amount" min="0" step="0.01" class="form-control" value="{{ old('discount_amount', 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Biaya Tambahan (Rp)</label>
                    <input type="number" name="additional_fee" min="0" step="0.01" class="form-control" value="{{ old('additional_fee', 0) }}">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Catatan</label>
                    <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Draf</button>
                    <a href="{{ route('admin.invoices.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
