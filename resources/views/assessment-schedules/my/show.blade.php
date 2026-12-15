@extends('layouts.app')

@section('title', 'Detail Jadwal Asesmen Saya')

@section('page-header')
    <x-page-header :title="$schedule->displayTitle()" :subtitle="'Jadwal '.$schedule->displayNumber()">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Jadwal Asesmen Saya', 'url' => route('assessment-schedules.my.index')],
                ['label' => $schedule->displayNumber()],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessment-schedules.my.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card sim-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Informasi Asesmen</span>
                    <x-schedule-status :status="$schedule->status" />
                </div>
                <div class="card-body">
                    <div class="row g-3 small">
                        <div class="col-12 col-md-6">
                            <div class="text-muted">Nomor Jadwal</div>
                            <div class="fw-semibold font-monospace">{{ $schedule->displayNumber() }}</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="text-muted">Skema Sertifikasi</div>
                            <div class="fw-semibold">{{ $schedule->scheme?->name ?? $schedule->scheme_name_snapshot ?? '-' }}</div>
                            <div class="text-muted">Versi {{ $schedule->schemeVersion?->version ?? $schedule->scheme_version_snapshot ?? '-' }}</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="text-muted">Tanggal</div>
                            <div class="fw-semibold">{{ $schedule->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="text-muted">Waktu</div>
                            <div class="fw-semibold">{{ substr((string) $schedule->start_time, 0, 5) }} - {{ substr((string) $schedule->end_time, 0, 5) }}</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="text-muted">TUK</div>
                            <div class="fw-semibold">{{ $schedule->tuk?->name ?? $schedule->tuk_name_snapshot ?? '-' }}</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="text-muted">Lokasi / Ruang</div>
                            <div class="fw-semibold">{{ $schedule->location_name ?: '-' }}</div>
                            <div class="text-muted">{{ $schedule->room_name ? 'Ruang '.$schedule->room_name : '' }}</div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted">Alamat</div>
                            <div class="fw-semibold">{{ $schedule->address_snapshot ?: ($schedule->tuk?->address ?? '-') }}</div>
                        </div>
                        <div class="col-12">
                            <div class="text-muted">Catatan untuk Peserta</div>
                            <div>{{ $schedule->notes ?: '-' }}</div>
                        </div>
                    </div>

                    @if ($registration)
                        <div class="alert alert-light border small mt-3 mb-0">
                            Nomor pendaftaran Anda: <span class="font-monospace">{{ $registration->registration_number }}</span>
                        </div>
                    @endif

                    @if ($schedule->status === \App\Enums\ScheduleStatus::Cancelled)
                        <div class="alert alert-danger small mt-3 mb-0">
                            <strong>Jadwal ini dibatalkan.</strong>
                            <div>Alasan: {{ $schedule->cancellation_reason ?: '-' }}</div>
                        </div>
                    @endif

                    @if ($schedule->rescheduled_from_id)
                        <div class="alert alert-warning small mt-3 mb-0">
                            Jadwal ini merupakan hasil penjadwalan ulang. Alasan: {{ $schedule->reschedule_reason ?: '-' }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card sim-card">
                <div class="card-header">Informasi Penting</div>
                <div class="card-body small">
                    <ul class="mb-0 ps-3">
                        <li>Hadir tepat waktu sesuai tanggal dan waktu jadwal.</li>
                        <li>Bawa dokumen identitas dan dokumen persyaratan yang diminta.</li>
                        <li>Jadwal dapat berubah. Periksa halaman ini secara berkala.</li>
                        <li>Perubahan jadwal tidak dapat dilakukan langsung oleh Asesi.</li>
                        <li>Hubungi Admin LSP atau TUK jika memerlukan informasi lebih lanjut.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
