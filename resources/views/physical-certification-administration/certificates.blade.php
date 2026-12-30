@extends('layouts.app')

@section('title', 'Daftar Sertifikat Terbit')

@section('page-header')
    <x-page-header title="Daftar Sertifikat Terbit" subtitle="Daftar sertifikat yang telah terbit pada kegiatan dalam lingkup peran Anda. Data bersumber dari modul sertifikasi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => 'Daftar Sertifikat Terbit'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.physical-admin.certificates.index') }}" class="row g-2 align-items-end">
                @include('physical-certification-administration.partials.filters', ['filters' => $filters, 'options' => $options, 'showStatus' => false])
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.physical-admin.certificates.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-award me-1"></i> Sertifikat Terbit</span>
            <span class="badge text-bg-light border">Total {{ $certificates->total() }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Nomor Sertifikat</th><th>Nama</th><th>Skema</th><th>Keputusan</th><th>Status</th><th>Terbit</th><th>Berlaku</th></tr></thead>
                <tbody>
                    @forelse ($certificates as $certificate)
                        <tr>
                            <td class="small">
                                <div class="fw-semibold">{{ $certificate->certificate_number }}</div>
                                <div class="text-muted">{{ $certificate->verification_code }}</div>
                            </td>
                            <td class="small">{{ $certificate->applicant?->name ?? '-' }}<div class="text-muted">{{ $certificate->applicant?->applicant_number ?? '-' }}</div></td>
                            <td class="small">{{ $certificate->scheme?->name ?? '-' }}</td>
                            <td class="small">{{ $certificate->decision?->decision_number ?? '-' }}</td>
                            <td><span class="badge text-bg-{{ $certificate->status?->value === 'active' || $certificate->status?->value === 'issued' ? 'success' : 'secondary' }}">{{ $certificate->status?->label() ?? '-' }}</span></td>
                            <td class="small">{{ $certificate->issued_at?->format('d-m-Y') ?? '-' }}</td>
                            <td class="small">{{ $certificate->valid_from?->format('d-m-Y') ?? '-' }} s.d. {{ $certificate->valid_until?->format('d-m-Y') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada sertifikat terbit pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($certificates->hasPages())
            <div class="card-footer bg-white">{{ $certificates->links() }}</div>
        @endif
    </div>
@endsection
