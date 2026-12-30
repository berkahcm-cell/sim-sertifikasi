@extends('layouts.app')

@section('title', 'Dashboard WhatsApp')

@section('page-header')
    <x-page-header title="Dashboard WhatsApp" subtitle="Pemantauan notifikasi WhatsApp Click-to-Chat dan konfirmasi manual pengirim. Bukan bukti pengiriman otomatis.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'WhatsApp'],
                ['label' => 'Dashboard'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if (auth()->user()?->can('whatsapp.view'))
                <a href="{{ route('whatsapp.send.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i> Kirim Notifikasi</a>
            @endif
            @if (auth()->user()?->can('whatsapp.history.view'))
                <a href="{{ route('whatsapp.history.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-1"></i> Riwayat</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('whatsapp._nav')

    <div class="alert alert-info small" role="alert">
        <i class="bi bi-info-circle me-1"></i>
        Aplikasi hanya menyiapkan pesan dan membuka tautan <strong>Click-to-Chat (https://wa.me)</strong>. Aplikasi tidak memakai API/gateway WhatsApp.
        Status <strong>Konfirmasi Manual</strong> berarti pengirim telah mencentang pernyataan bahwa pesan sudah dikirim dari perangkat WhatsApp-nya, bukan bukti pengiriman/diterima dari WhatsApp.
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-2">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Disiapkan</div>
                    <div class="fs-3 fw-bold">{{ $stats['prepared'] }}</div>
                    <span class="badge text-bg-info">Prepared</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Dibuka</div>
                    <div class="fs-3 fw-bold">{{ $stats['opened'] }}</div>
                    <span class="badge text-bg-primary">Opened</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Konfirmasi Manual</div>
                    <div class="fs-3 fw-bold">{{ $stats['confirmed_sent'] }}</div>
                    <span class="badge text-bg-success">Confirmed</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Dibatalkan</div>
                    <div class="fs-3 fw-bold">{{ $stats['cancelled'] }}</div>
                    <span class="badge text-bg-dark">Cancelled</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Draft</div>
                    <div class="fs-3 fw-bold">{{ $stats['draft'] }}</div>
                    <span class="badge text-bg-secondary">Draft</span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-2">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase fw-semibold">Total</div>
                    <div class="fs-3 fw-bold">{{ $stats['total'] }}</div>
                    <span class="small text-muted">Sesuai filter</span>
                </div>
            </div>
        </div>
    </div>

    @include('whatsapp._log_filters', ['filterRoute' => 'whatsapp.dashboard'])

    <div class="card sim-card">
        <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i> Notifikasi Terbaru</div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Waktu</th>
                        <th>Penerima</th>
                        <th>Pendaftaran / Skema / TUK</th>
                        <th>Pengirim</th>
                        <th>Template</th>
                        <th>Status</th>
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
                            </td>
                            <td class="small">{{ $log->template?->name ?? ($log->metadata['template_name'] ?? '-') }}</td>
                            <td>
                                <span class="badge text-bg-{{ $log->status?->badgeClass() ?? 'secondary' }}">{{ $log->status?->label() ?? '-' }}</span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('whatsapp.logs.show', $log) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted small py-4">Belum ada notifikasi WhatsApp sesuai filter.</td>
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
