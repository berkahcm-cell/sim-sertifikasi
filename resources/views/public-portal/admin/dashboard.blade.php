@extends('layouts.app')

@section('title', 'Dashboard Portal Publik')

@section('page-header')
    <x-page-header title="Dashboard Portal Publik" subtitle="Ringkasan konten dan publikasi Portal Informasi Publik LSP KOMSINDO.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Portal Publik'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-outline-primary">
                <i class="bi bi-box-arrow-up-right me-1"></i> Lihat Portal Publik
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <x-flash />

    <div class="row g-3 mb-3">
        @php
            $cards = [
                ['label' => 'Panduan Asesi', 'value' => $stats['guides'], 'published' => $stats['guides_published'], 'icon' => 'bi-book', 'route' => 'admin.public-portal.guides.index'],
                ['label' => 'FAQ', 'value' => $stats['faqs'], 'published' => $stats['faqs_published'], 'icon' => 'bi-question-circle', 'route' => 'admin.public-portal.faqs.index'],
                ['label' => 'Pengumuman', 'value' => $stats['announcements'], 'published' => $stats['announcements_published'], 'icon' => 'bi-megaphone', 'route' => 'admin.public-portal.announcements.index'],
                ['label' => 'Banner', 'value' => $stats['banners'], 'published' => $stats['banners_published'], 'icon' => 'bi-image', 'route' => 'admin.public-portal.banners.index'],
            ];
        @endphp
        @foreach ($cards as $card)
            @can('public_portal.view')
                <div class="col-sm-6 col-xl-3">
                    <div class="card sim-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="badge text-bg-light">{{ $card['label'] }}</span>
                                <i class="bi {{ $card['icon'] }} fs-4 text-primary"></i>
                            </div>
                            <div class="fs-3 fw-bold">{{ $card['value'] }}</div>
                            <div class="small text-muted">{{ $card['published'] }} terpublikasi</div>
                        </div>
                        <div class="card-footer bg-white border-0 pt-0">
                            <a href="{{ route($card['route']) }}" class="small text-decoration-none">Kelola <i class="bi bi-arrow-right ms-1"></i></a>
                        </div>
                    </div>
                </div>
            @endcan
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="small text-muted">Skema Terpublikasi</div>
                    <div class="fs-3 fw-bold">{{ $stats['schemes_published'] }}</div>
                    <div class="small text-muted">Skema aktif, berlaku, dan memiliki tanggal publikasi.</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="small text-muted">Jadwal Uji Publik</div>
                    <div class="fs-3 fw-bold">{{ $stats['schedules_published'] }}</div>
                    <div class="small text-muted">Jadwal yang disetujui tampil di portal publik.</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <div class="small text-muted">Status Publikasi Fitur</div>
                    <div class="small mt-2">
                        <div class="d-flex justify-content-between"><span>Uji Berlangsung</span><span class="badge text-bg-{{ $settings['ongoing_publication'] ? 'success' : 'secondary' }}">{{ $settings['ongoing_publication'] ? 'Aktif' : 'Nonaktif' }}</span></div>
                        <div class="d-flex justify-content-between mt-1"><span>Pendaftaran</span><span class="badge text-bg-{{ $settings['registration_enabled'] ? 'success' : 'secondary' }}">{{ $settings['registration_enabled'] ? 'Aktif' : 'Nonaktif' }}</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Riwayat Publikasi Terbaru</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Jenis</th>
                        <th>Aksi</th>
                        <th>Status Lama</th>
                        <th>Status Baru</th>
                        <th>Catatan</th>
                        <th>Pelaku</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($histories as $history)
                        <tr>
                            <td class="text-nowrap small">{{ $history->created_at?->format('d-m-Y H:i') }}</td>
                            <td class="small text-capitalize">{{ $history->publication_type }}</td>
                            <td><span class="badge text-bg-light">{{ $history->action }}</span></td>
                            <td class="small">{{ $history->old_status ?: '-' }}</td>
                            <td class="small">{{ $history->new_status ?: '-' }}</td>
                            <td class="small">{{ $history->note ?: '-' }}</td>
                            <td class="small">{{ $history->actor?->name ?? 'Sistem' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat publikasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
