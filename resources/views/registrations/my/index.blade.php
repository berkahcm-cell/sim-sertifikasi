@extends('layouts.app')

@section('title', 'Pendaftaran Saya')

@section('page-header')
    <x-page-header title="Pendaftaran Saya" subtitle="Pantau status dan riwayat pendaftaran sertifikasi Anda.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Pendaftaran Saya'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('applicant.profile.edit') }}" class="btn btn-outline-secondary">
                <i class="bi bi-person-gear me-1"></i> Profil Asesi
            </a>
            <a href="{{ route('registrations.my.create') }}" class="btn btn-primary">
                <i class="bi bi-clipboard-plus me-1"></i> Pendaftaran Baru
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Riwayat Pendaftaran</span>
            <span class="badge text-bg-light fw-normal">{{ $registrations->total() }} pendaftaran</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">Nomor Pendaftaran</th>
                        <th scope="col">Skema</th>
                        <th scope="col">Mitra / TUK</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Status</th>
                        <th scope="col">APL-01</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registrations as $registration)
                        <tr>
                            <td>
                                <span class="font-monospace small">{{ $registration->displayNumber() }}</span>
                                @if (! $registration->registration_number)
                                    <div class="small text-muted">Nomor dibuat saat dikirim</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $registration->scheme?->name ?? '-' }}</div>
                                <div class="small text-muted font-monospace">{{ $registration->scheme?->code }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $registration->mitra?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $registration->tuk?->name ?? '-' }}</div>
                            </td>
                            <td class="small">{{ $registration->registered_at?->format('d-m-Y') ?? '-' }}</td>
                            <td><x-registration-status :status="$registration->status" /></td>
                            <td>
                                @if ($registration->apl01Form)
                                    <x-apl01-status :status="$registration->apl01Form->status" />
                                @else
                                    <span class="badge text-bg-light text-dark">Belum diisi</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('apl01.my.show', ['registration' => $registration]) }}" class="btn btn-sm btn-outline-primary" title="Formulir APL-01">
                                    <i class="bi bi-file-earmark-text"></i>
                                </a>
                                <a href="{{ route('registrations.my.show', $registration) }}" class="btn btn-sm btn-outline-secondary" title="Detail">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @if ($registration->isEditableByApplicant())
                                    <a href="{{ route('registrations.my.edit', $registration) }}" class="btn btn-sm btn-outline-secondary" title="Ubah">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endif
                                @if ($registration->registration_number)
                                    <a href="{{ route('registrations.my.proof', $registration) }}" class="btn btn-sm btn-outline-secondary" title="Bukti">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-clipboard-x fs-2 d-block mb-2"></i>
                                Belum ada pendaftaran. Mulai pendaftaran baru setelah profil Anda lengkap.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($registrations->hasPages())
            <div class="card-footer bg-white">{{ $registrations->links() }}</div>
        @endif
    </div>
@endsection
