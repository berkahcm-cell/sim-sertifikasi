@extends('layouts.app')

@section('title', 'Dashboard Administrasi Asesmen')

@section('page-header')
    <x-page-header title="Dashboard Administrasi Asesmen" subtitle="Ringkasan jadwal, kehadiran, penugasan asesor, berita acara, dan dokumen administrasi internal LSP Komsindo berdasarkan data PostgreSQL nyata.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Dashboard Administrasi Asesmen'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.documents.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-text me-1"></i> Administrasi Asesmen</a>
            <a href="{{ route('admin.assessment-admin.print-history.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-1"></i> Riwayat Cetak</a>
            <a href="{{ route('admin.assessment-admin.minutes.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Buat Berita Acara</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-info small" role="alert">
        <i class="bi bi-shield-lock me-1"></i>
        <strong>{{ config('sim_serti.assessment_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO') }}</strong> &middot;
        Seluruh dokumen bersifat internal LSP Komsindo dan tidak mengklaim format resmi BNSP. Data mengikuti lingkup peran Anda.
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.assessment-admin.dashboard') }}" class="row g-2 align-items-end">
                @include('certification-administration.partials.schedule-filters', ['filters' => $filters, 'options' => $options, 'showStatus' => true])
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('admin.assessment-admin.dashboard') }}" class="btn btn-outline-secondary" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
                <div class="col-12 text-muted small mt-1">Periode aktif: <strong>{{ $periodLabel }}</strong> &middot; Zona waktu {{ config('sim_serti.assessment_admin.timezone', 'Asia/Jakarta') }}.</div>
            </form>
        </div>
    </div>

    @php
        $metricCards = [
            ['key' => 'jadwal_hari_ini', 'label' => 'Jadwal Hari Ini', 'icon' => 'bi-calendar-event', 'tone' => 'primary'],
            ['key' => 'jadwal_mendatang', 'label' => 'Jadwal Mendatang', 'icon' => 'bi-calendar-plus', 'tone' => 'info'],
            ['key' => 'asesi_terdaftar', 'label' => 'Asesi Terdaftar', 'icon' => 'bi-people', 'tone' => 'secondary'],
            ['key' => 'asesi_hadir', 'label' => 'Asesi Hadir', 'icon' => 'bi-person-check', 'tone' => 'success'],
            ['key' => 'asesi_belum_konfirmasi', 'label' => 'Asesi Belum Konfirmasi', 'icon' => 'bi-person-question', 'tone' => 'warning'],
            ['key' => 'asesor_bertugas', 'label' => 'Asesor Bertugas', 'icon' => 'bi-person-badge', 'tone' => 'primary'],
            ['key' => 'berita_acara_belum_dibuat', 'label' => 'Berita Acara Belum Dibuat', 'icon' => 'bi-file-earmark-x', 'tone' => 'danger'],
            ['key' => 'dokumen_belum_dicetak', 'label' => 'Dokumen Belum Dicetak', 'icon' => 'bi-printer', 'tone' => 'warning'],
            ['key' => 'dokumen_menunggu_review', 'label' => 'Dokumen Menunggu Review', 'icon' => 'bi-hourglass-split', 'tone' => 'info'],
            ['key' => 'dokumen_final', 'label' => 'Dokumen Final', 'icon' => 'bi-check2-circle', 'tone' => 'success'],
        ];
    @endphp
    <div class="row g-3 mb-4">
        @foreach ($metricCards as $card)
            <div class="col-6 col-lg-4 col-xxl-2">
                <div class="card sim-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="text-muted small">{{ $card['label'] }}</div>
                                <div class="fs-4 fw-semibold">{{ number_format((int) ($data['metrics'][$card['key']] ?? 0), 0, ',', '.') }}</div>
                            </div>
                            <i class="bi {{ $card['icon'] }} fs-4 text-{{ $card['tone'] }}"></i>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-6">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-calendar-day me-1"></i> Jadwal Hari Ini</div>
                <div class="list-group list-group-flush">
                    @forelse ($data['schedulesToday'] as $schedule)
                        <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold">{{ $schedule->schedule_number ?: '#'.$schedule->id }} &middot; {{ $schedule->title ?: $schedule->displayTitle() }}</div>
                                <div class="small text-muted">{{ $schedule->scheme?->name ?? '-' }} &middot; {{ $schedule->tuk?->name ?? '-' }} &middot; {{ $schedule->start_time ?: '-' }} s.d. {{ $schedule->end_time ?: '-' }}</div>
                            </div>
                            <div class="d-flex gap-1">
                                <a href="{{ route('admin.assessment-admin.attendance.applicant.show', $schedule->id) }}" class="btn btn-outline-primary btn-sm">Daftar Hadir</a>
                                <a href="{{ route('admin.assessment-admin.preparation.show', $schedule->id) }}" class="btn btn-outline-secondary btn-sm">Persiapan</a>
                            </div>
                        </div>
                    @empty
                        <div class="list-group-item text-muted small">Tidak ada jadwal pada tanggal hari ini dalam lingkup Anda.</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-calendar-week me-1"></i> Jadwal Mendatang</div>
                <div class="list-group list-group-flush">
                    @forelse ($data['schedulesUpcoming'] as $schedule)
                        <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <div class="fw-semibold">{{ $schedule->schedule_number ?: '#'.$schedule->id }} &middot; {{ $schedule->title ?: $schedule->displayTitle() }}</div>
                                <div class="small text-muted">{{ $schedule->assessment_date?->format('d-m-Y') }} &middot; {{ $schedule->scheme?->name ?? '-' }} &middot; {{ $schedule->tuk?->name ?? '-' }}</div>
                            </div>
                            <a href="{{ route('admin.assessment-admin.attendance.applicant.show', $schedule->id) }}" class="btn btn-outline-primary btn-sm">Lihat</a>
                        </div>
                    @empty
                        <div class="list-group-item text-muted small">Belum ada jadwal mendatang dalam lingkup Anda.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="card sim-card mb-4">
        <div class="card-header fw-semibold"><i class="bi bi-collection me-1"></i> Status Registri Dokumen</div>
        <div class="card-body">
            <div class="row g-2">
                @foreach (\App\Modules\CertificationAdministration\Support\DocumentStatus::cases() as $status)
                    <div class="col-6 col-md-4 col-xl-2">
                        <div class="border rounded-3 p-2 bg-body-tertiary h-100">
                            <div class="small text-muted">{{ $status->label() }}</div>
                            <div class="fs-5 fw-semibold">{{ (int) ($data['documentStatus'][$status->value] ?? 0) }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header fw-semibold"><i class="bi bi-grid me-1"></i> Navigasi Administrasi Sertifikasi</div>
        <div class="card-body">
            <div class="row g-2">
                @foreach ([
                    ['Dashboard Administrasi', 'admin.assessment-admin.dashboard', 'bi-speedometer2', 'assessment-admin.dashboard.view'],
                    ['Administrasi Asesmen', 'admin.assessment-admin.documents.index', 'bi-file-earmark-text', 'assessment-admin.document-history.view'],
                    ['Daftar Hadir Asesi', 'admin.assessment-admin.attendance.applicant.index', 'bi-person-check', 'assessment-admin.attendance.applicant.view'],
                    ['Daftar Hadir Asesor', 'admin.assessment-admin.attendance.assessor.index', 'bi-person-badge', 'assessment-admin.attendance.assessor.view'],
                    ['Surat Tugas Asesor', 'admin.assessment-admin.assignment-letters.index', 'bi-envelope-paper', 'assessment-admin.assignment-letter.view'],
                    ['Dokumen Persiapan', 'admin.assessment-admin.preparation.index', 'bi-journal-text', 'assessment-admin.preparation-documents.view'],
                    ['Formulir Pelaksanaan', 'admin.assessment-admin.forms.index', 'bi-ui-checks', 'assessment-admin.forms.view'],
                    ['Berita Acara Asesmen', 'admin.assessment-admin.minutes.index', 'bi-file-earmark-medical', 'assessment-admin.minutes.create'],
                    ['Hasil Asesmen', 'admin.assessment-admin.results.index', 'bi-clipboard-data', 'assessment-admin.results.view'],
                    ['Rekomendasi Asesor', 'admin.assessment-admin.recommendations.index', 'bi-chat-square-quote', 'assessment-admin.recommendations.view'],
                    ['Keputusan Sertifikasi', 'admin.assessment-admin.decisions.index', 'bi-check2-square', 'assessment-admin.decisions.view'],
                    ['Rekapitulasi Dokumen', 'admin.assessment-admin.documents.recap', 'bi-bar-chart-steps', 'assessment-admin.document-history.view'],
                    ['Template Dokumen', 'admin.assessment-admin.templates.index', 'bi-layout-text-window-reverse', 'assessment-admin.templates.manage'],
                    ['Riwayat Cetak', 'admin.assessment-admin.print-history.index', 'bi-clock-history', 'assessment-admin.document-history.view'],
                ] as [$label, $routeName, $icon, $permission])
                    @if (auth()->user()?->can($permission))
                        <div class="col-12 col-md-6 col-xl-4">
                            <a href="{{ route($routeName) }}" class="btn btn-outline-secondary w-100 text-start d-flex align-items-center gap-2">
                                <i class="bi {{ $icon }}"></i><span>{{ $label }}</span>
                            </a>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
@endsection
