@extends('layouts.app')

@section('title', 'Verifikasi Pendaftaran Akun Asesor')

@section('page-header')
    <x-page-header title="Verifikasi Pendaftaran Akun Asesor" subtitle="Tinjau permintaan pendaftaran akun Asesor, verifikasi manual, kirim ulang email verifikasi, atau tolak permintaan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pendaftaran Sertifikasi'],
                ['label' => 'Verifikasi Pendaftaran Akun Asesor'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('components.flash')

    @if ($errors->has('verification'))
        <div class="alert alert-danger small" role="alert">
            <i class="bi bi-exclamation-octagon-fill me-1"></i> {{ $errors->first('verification') }}
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="small text-muted">Menunggu Verifikasi</div>
                    <div class="fs-4 fw-bold text-secondary">{{ $stats['pending'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="small text-muted">Terverifikasi</div>
                    <div class="fs-4 fw-bold text-success">{{ $stats['verified'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="small text-muted">Kedaluwarsa</div>
                    <div class="fs-4 fw-bold text-warning">{{ $stats['expired'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="small text-muted">Ditolak</div>
                    <div class="fs-4 fw-bold text-danger">{{ $stats['rejected'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('assessor-registrations.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-lg-6">
                    <label for="search" class="form-label small fw-semibold">Cari</label>
                    <input type="search" class="form-control" id="search" name="search"
                           value="{{ $filters['search'] ?? '' }}" placeholder="Nama, email, NIK, atau nomor registrasi">
                </div>
                <div class="col-8 col-lg-4">
                    <label for="status" class="form-label small fw-semibold">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">Semua status</option>
                        <option value="pending_verification" @selected(($filters['status'] ?? '') === 'pending_verification')>Menunggu Verifikasi</option>
                        <option value="verified" @selected(($filters['status'] ?? '') === 'verified')>Terverifikasi</option>
                        <option value="expired" @selected(($filters['status'] ?? '') === 'expired')>Kedaluwarsa</option>
                        <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>Ditolak</option>
                    </select>
                </div>
                <div class="col-4 col-lg-2 d-grid">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Filter</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold"><i class="bi bi-person-badge me-1"></i> Daftar Pendaftaran Akun Asesor</span>
            <span class="small text-muted">{{ $registrations->total() }} permintaan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Pemohon</th>
                        <th>Kontak</th>
                        <th>Terdaftar</th>
                        <th>Batas Verifikasi</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registrations as $registration)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $registration->name }}@if ($registration->title) <span class="fw-normal text-muted">{{ $registration->title }}</span>@endif</div>
                                <div class="small text-muted">{{ $registration->email }}</div>
                                <div class="small text-muted font-monospace">NIK {{ $registration->national_id }}</div>
                                @if ($registration->competency_field)
                                    <div class="small text-muted">{{ $registration->competency_field }}</div>
                                @endif
                            </td>
                            <td class="small">
                                <div>{{ $registration->phone }}</div>
                                <div class="text-muted">{{ \Illuminate\Support\Str::limit($registration->address, 40) }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $registration->created_at?->format('d-m-Y H:i') }}</div>
                                <div class="text-muted font-monospace">{{ \Illuminate\Support\Str::limit($registration->uuid, 8, '...') }}</div>
                            </td>
                            <td class="small">
                                @if ($registration->expires_at)
                                    <div>{{ $registration->expires_at->format('d-m-Y H:i') }}</div>
                                    @if ($registration->isPending() && $registration->isExpired())
                                        <span class="badge text-bg-warning">Lewat batas</span>
                                    @endif
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge text-bg-{{ $registration->statusBadgeClass() }}">{{ $registration->statusLabel() }}</span>
                                @if ($registration->resend_count > 0)
                                    <div class="small text-muted mt-1">Dikirim ulang {{ $registration->resend_count }}x</div>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    <a href="{{ route('assessor-registrations.show', $registration) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye me-1"></i> Detail
                                    </a>
                                    @if ($registration->isPending() && ! $registration->isExpired() && auth()->user()->can('assessor_registrations.verify'))
                                        <form method="POST" action="{{ route('assessor-registrations.verify', $registration) }}"
                                              onsubmit="return confirm('Verifikasi dan aktifkan akun {{ $registration->name }}?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check2-circle me-1"></i> Verifikasi
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Belum ada permintaan pendaftaran akun asesor yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($registrations->hasPages())
            <div class="card-footer">
                {{ $registrations->links() }}
            </div>
        @endif
    </div>
@endsection
