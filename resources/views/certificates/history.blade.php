@extends('layouts.app')

@section('title', 'Riwayat Sertifikat '.$certificate->certificate_number)

@section('page-header')
    <x-page-header title="Riwayat Sertifikat {{ $certificate->certificate_number }}" subtitle="Jejak audit siklus hidup dan riwayat verifikasi publik sertifikat.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Sertifikat Digital', 'url' => route('certificates.index')],
                ['label' => $certificate->certificate_number, 'url' => route('certificates.show', $certificate)],
                ['label' => 'Riwayat'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('certificates.show', $certificate) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali ke Detail</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('certificates._flash')

    <div class="card sim-card mb-3">
        <div class="card-header bg-transparent fw-semibold">Riwayat Perubahan Status dan Dokumen</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Aksi</th>
                        <th>Status</th>
                        <th>Alasan</th>
                        <th>Pelaku</th>
                        <th>Metadata</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($certificate->histories as $history)
                        <tr class="small">
                            <td class="text-nowrap">{{ $history->occurred_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') ?? '-' }} WIB</td>
                            <td class="font-monospace">{{ $history->action }}</td>
                            <td>{{ $history->from_status?->label() ?? '-' }} &rarr; {{ $history->to_status?->label() ?? '-' }}</td>
                            <td>{{ $history->reason ?? '-' }}</td>
                            <td>{{ $history->actor?->name ?? 'Sistem' }}</td>
                            <td class="font-monospace text-break">
                                @if (is_array($history->metadata) && $history->metadata !== [])
                                    {{ json_encode($history->metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($canViewVerifications)
        <div class="card sim-card">
            <div class="card-header bg-transparent fw-semibold">Riwayat Verifikasi Publik</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Hasil</th>
                            <th>Hash Kode</th>
                            <th>Hash IP</th>
                            <th>Hash User-Agent</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($certificate->verifications as $verification)
                            <tr class="small">
                                <td class="text-nowrap">{{ $verification->verified_at?->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') ?? '-' }} WIB</td>
                                <td><span class="badge text-bg-{{ $verification->result?->badgeClass() ?? 'secondary' }}">{{ $verification->result?->label() ?? '-' }}</span></td>
                                <td class="font-monospace text-break">{{ $verification->verification_code ?? '-' }}</td>
                                <td class="font-monospace text-break">{{ $verification->ip_hash ?? '-' }}</td>
                                <td class="font-monospace text-break">{{ $verification->user_agent_hash ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada verifikasi publik.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
