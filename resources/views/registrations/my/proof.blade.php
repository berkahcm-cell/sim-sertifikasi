@extends('layouts.app')

@section('title', 'Bukti Pendaftaran')

@section('page-header')
    <x-page-header title="Bukti Pendaftaran" subtitle="Simpan atau cetak bukti ini sebagai tanda pendaftaran telah diterima.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pendaftaran Saya', 'url' => route('registrations.my.index')],
                ['label' => 'Bukti Pendaftaran'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Cetak
            </button>
            <a href="{{ route('registrations.my.show', $registration) }}" class="btn btn-outline-secondary">Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mx-auto" style="max-width: 52rem;">
        <div class="card-body p-4 p-md-5">
            <div class="text-center border-bottom pb-4 mb-4">
                <div class="fw-bold fs-5">{{ config('sim_serti.organization') }}</div>
                <div class="text-muted small">Sistem Informasi Manajemen Sertifikasi Kompetensi</div>
                <div class="h6 fw-semibold mt-3 mb-0">BUKTI PENDAFTARAN SERTIFIKASI</div>
            </div>

            <div class="row g-3 small">
                <div class="col-md-6"><span class="text-muted d-block">Nomor Pendaftaran</span><span class="font-monospace fw-semibold">{{ $registration->registration_number }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Tanggal Dikirim</span><span class="fw-semibold">{{ $registration->submitted_at?->format('d-m-Y H:i') }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Nama Asesi</span><span class="fw-semibold">{{ $registration->applicant?->name }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">NIK</span><span class="font-monospace">{{ $registration->applicant?->maskedNik() }}</span></div>
                <div class="col-12"><span class="text-muted d-block">Skema Sertifikasi</span><span class="fw-semibold">{{ $registration->scheme?->name }} ({{ $registration->scheme?->code }})</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Mitra</span><span class="fw-semibold">{{ $registration->mitra?->name }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">TUK</span><span class="fw-semibold">{{ $registration->tuk?->name }}</span></div>
                <div class="col-md-6"><span class="text-muted d-block">Status</span><x-registration-status :status="$registration->status" /></div>
                <div class="col-md-6"><span class="text-muted d-block">Sumber</span><span class="fw-semibold">{{ config('sim_serti.registration_sources.'.$registration->source, $registration->source) }}</span></div>
            </div>

            <div class="alert alert-info small mt-4 mb-0">
                <i class="bi bi-info-circle me-1"></i>
                Bukti ini merupakan konfirmasi pendaftaran, bukan sertifikat kompetensi. Status pendaftaran dapat
                berubah setelah proses verifikasi Admin LSP.
            </div>

            <div class="text-muted small text-center mt-4">
                Dicetak pada {{ now()->format('d-m-Y H:i') }} WIB
            </div>
        </div>
    </div>
@endsection
