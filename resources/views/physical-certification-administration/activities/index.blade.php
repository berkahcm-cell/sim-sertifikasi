@extends('layouts.app')

@section('title', 'Daftar Kegiatan Sertifikasi')

@section('page-header')
    <x-page-header title="Daftar Kegiatan Sertifikasi" subtitle="Kegiatan sertifikasi dalam lingkup peran Anda beserta ringkasan dokumen dan paket laporannya.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => 'Daftar Kegiatan Sertifikasi'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.physical-admin.activities.index') }}" class="row g-2 align-items-end">
                @include('physical-certification-administration.partials.filters', ['filters' => $filters, 'options' => $options, 'showStatus' => true, 'scheduleStatuses' => $scheduleStatuses])
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.physical-admin.activities.index') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold"><i class="bi bi-calendar3 me-1"></i> Kegiatan</span>
            <span class="badge text-bg-light border">Total {{ $activities->total() }} kegiatan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nomor / Judul</th>
                        <th>Tanggal</th>
                        <th>Skema / TUK / Mitra</th>
                        <th>Status</th>
                        <th>Peserta / Asesmen</th>
                        <th>Dokumen</th>
                        <th>Paket</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activities as $activity)
                        @php
                            $status = $activity->status;
                            $docCount = $documentCounts->get($activity->id);
                            $pkgCount = $packageCounts->get($activity->id);
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $activity->schedule_number ?: '#'.$activity->id }}</div>
                                <div class="small text-muted">{{ $activity->title ?: $activity->scheme?->name }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $activity->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                                <div class="text-muted">{{ $activity->start_time ?: '-' }} s.d. {{ $activity->end_time ?: '-' }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $activity->scheme?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $activity->tuk?->name ?? '-' }} &middot; {{ $activity->mitra?->name ?? '-' }}</div>
                            </td>
                            <td><span class="badge text-bg-{{ $status?->badgeClass() ?? 'secondary' }}">{{ $status?->label() ?? '-' }}</span></td>
                            <td class="small">{{ $activity->schedule_applicants_count ?? 0 }} peserta &middot; {{ $activity->assessments_count ?? 0 }} asesmen</td>
                            <td class="small">{{ (int) ($docCount->total ?? 0) }} dok &middot; {{ (int) ($docCount->final_total ?? 0) }} final</td>
                            <td class="small">{{ (int) ($pkgCount->total ?? 0) }} paket</td>
                            <td><a href="{{ route('admin.physical-admin.activities.show', $activity->id) }}" class="btn btn-outline-primary btn-sm">Pusat Dokumen</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada kegiatan pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($activities->hasPages())
            <div class="card-footer bg-white">{{ $activities->links() }}</div>
        @endif
    </div>
@endsection
