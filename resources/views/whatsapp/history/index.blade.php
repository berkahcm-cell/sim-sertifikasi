@extends('layouts.app')

@section('title', 'Riwayat Notifikasi WhatsApp')

@section('page-header')
    <x-page-header title="Riwayat Notifikasi WhatsApp" subtitle="Riwayat penyiapan, pembukaan, konfirmasi manual, dan pembatalan notifikasi Click-to-Chat sesuai hak akses.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'WhatsApp', 'url' => route('whatsapp.dashboard')],
                ['label' => 'Riwayat Notifikasi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if (auth()->user()?->can('whatsapp.history.export'))
                <a href="{{ route('whatsapp.history.export', request()->query()) }}" class="btn btn-success btn-sm">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor CSV
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('whatsapp._nav')

    <div class="alert alert-secondary small" role="alert">
        <i class="bi bi-shield-lock me-1"></i>
        Riwayat memuat snapshot nomor, pesan, dan status. Akses dibatasi untuk Admin LSP/Superadmin sesuai lingkup serta Asesor hanya untuk riwayat yang ia siapkan sendiri. Jangan bagikan ekspor CSV di luar kepentingan resmi.
    </div>

    @include('whatsapp._log_filters', ['filterRoute' => 'whatsapp.history.index'])

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-clock-history me-1"></i> Daftar Riwayat</span>
            <span class="badge text-bg-secondary">{{ $logs->total() }} data</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Waktu</th>
                        <th>Penerima</th>
                        <th>Pendaftaran / Skema / TUK</th>
                        <th>Pengirim</th>
                        <th>Status</th>
                        <th>Disiapkan</th>
                        <th>Dibuka</th>
                        <th>Konfirmasi Manual</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="small">{{ $log->created_at?->format('d-m-Y H:i') }}</td>
                            <td class="small">
                                <div class="fw-semibold">{{ $log->applicant?->name ?? ($log->metadata['recipient_name'] ?? '-') }}</div>
                                <div class="text-muted font-monospace">{{ $log->recipient_phone_snapshot ? '+'.$log->recipient_phone_snapshot : '-' }}</div>
                            </td>
                            <td class="small">
                                <div class="font-monospace">{{ $log->registration?->registration_number ?? '-' }}</div>
                                <div class="text-muted">{{ $log->registration?->scheme?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $log->registration?->tuk?->name ?? '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $log->metadata['sender_name'] ?? $log->sender?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $log->senderRoleLabel() }}</div>
                                <div class="text-muted font-monospace">{{ $log->sender_phone_snapshot ? '+'.$log->sender_phone_snapshot : '-' }}</div>
                            </td>
                            <td>
                                <span class="badge text-bg-{{ $log->status?->badgeClass() ?? 'secondary' }}">{{ $log->status?->label() ?? '-' }}</span>
                            </td>
                            <td class="small">{{ $log->prepared_at?->format('d-m-Y H:i') ?? '-' }}</td>
                            <td class="small">{{ $log->opened_at?->format('d-m-Y H:i') ?? '-' }}</td>
                            <td class="small">{{ $log->confirmed_sent_at?->format('d-m-Y H:i') ?? '-' }}</td>
                            <td class="text-end">
                                <a href="{{ route('whatsapp.logs.show', $log) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted small py-4">Belum ada riwayat notifikasi sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="card-footer">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
