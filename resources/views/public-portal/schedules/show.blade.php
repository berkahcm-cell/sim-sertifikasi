@extends('layouts.public')

@section('title', 'Detail Jadwal Uji')

@section('content')
    <section class="portal-hero py-5">
        <div class="container py-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-2 small">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}" class="link-light text-decoration-none">Beranda</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('public.schedules.index') }}" class="link-light text-decoration-none">Jadwal Uji</a></li>
                    <li class="breadcrumb-item active text-white-50" aria-current="page">Detail</li>
                </ol>
            </nav>
            <h1 class="h2 fw-bold mb-2">{{ $scheme_name }}</h1>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <span class="badge text-bg-light">{{ $registration_status }}</span>
                @if ($schedule_number)
                    <span class="badge bg-white bg-opacity-25 font-monospace">{{ $schedule_number }}</span>
                @endif
            </div>
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="portal-card p-4 mb-4">
                        <h2 class="h5 fw-bold mb-3">Informasi Pelaksanaan</h2>
                        <div class="row g-3 small">
                            <div class="col-md-6">
                                <div class="text-muted">Skema Sertifikasi</div>
                                <div class="fw-semibold">{{ $scheme_name }}</div>
                                <div class="text-muted font-monospace">{{ $scheme_code }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted">Tanggal</div>
                                <div class="fw-semibold">{{ $assessment_date ? \Illuminate\Support\Carbon::parse($assessment_date)->locale('id')->translatedFormat('l, d F Y') : '-' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted">Waktu</div>
                                <div class="fw-semibold">{{ $start_time }} - {{ $end_time }} WIB</div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted">Status Pendaftaran</div>
                                <div class="fw-semibold">{{ $registration_status }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted">TUK</div>
                                <div class="fw-semibold">{{ $tuk_name ?? '-' }}</div>
                                @if ($tuk_address)<div class="text-muted">{{ $tuk_address }}</div>@endif
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted">Ruang / Lokasi</div>
                                <div class="fw-semibold">{{ $room_name ?: '-' }}</div>
                                @if ($location_name)<div class="text-muted">{{ $location_name }}</div>@endif
                            </div>
                            @if ($mitra_name)
                                <div class="col-md-6">
                                    <div class="text-muted">Mitra</div>
                                    <div class="fw-semibold">{{ $mitra_name }}</div>
                                </div>
                            @endif
                            <div class="col-md-6">
                                <div class="text-muted">Batas Pendaftaran</div>
                                <div class="fw-semibold">{{ $registration_deadline ? \Illuminate\Support\Carbon::parse($registration_deadline)->format('d-m-Y') : '-' }}</div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted">Kapasitas Peserta</div>
                                <div class="fw-semibold">{{ $participant_capacity }} peserta</div>
                            </div>
                            <div class="col-md-6">
                                <div class="text-muted">Sisa Kuota</div>
                                <div class="fw-semibold">{{ $remaining_quota }} kursi</div>
                            </div>
                        </div>
                        @if ($scheme_description)
                            <hr>
                            <h3 class="h6 fw-bold mb-2">Deskripsi Skema</h3>
                            <p class="small text-muted mb-0" style="white-space: pre-line;">{{ $scheme_description }}</p>
                        @endif
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="portal-card p-4 mb-4">
                        <h2 class="h6 fw-bold mb-2">Pendaftaran</h2>
                        @if ($registration_open)
                            <div class="alert alert-success small">
                                <i class="bi bi-check-circle me-1"></i> Pendaftaran sedang dibuka.
                            </div>
                            <div class="d-grid gap-2">
                                @if ($registrationEnabled ?? true)
                                    <a href="{{ route('register.asesi.form') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Daftar Akun Asesi</a>
                                @endif
                                <a href="{{ route('login') }}" class="btn btn-outline-primary"><i class="bi bi-box-arrow-in-right me-1"></i> Login untuk Mendaftar</a>
                            </div>
                        @else
                            <div class="alert alert-warning small mb-0">
                                <i class="bi bi-info-circle me-1"></i> Pendaftaran belum dibuka atau sudah ditutup untuk jadwal ini (status: {{ $registration_status }}).
                            </div>
                        @endif
                    </div>
                    <div class="portal-card p-4">
                        <h2 class="h6 fw-bold mb-2">Halaman Terkait</h2>
                        <div class="d-grid gap-2">
                            @if ($scheme_id)
                                <a href="{{ route('public.schemes.show', $scheme_id) }}" class="btn btn-sm btn-outline-primary text-start"><i class="bi bi-journal-check me-2"></i>Detail Skema</a>
                            @endif
                            <a href="{{ route('public.schedules.index') }}" class="btn btn-sm btn-outline-secondary text-start"><i class="bi bi-calendar3 me-2"></i>Semua Jadwal Uji</a>
                            <a href="{{ route('public.guides.index') }}" class="btn btn-sm btn-outline-secondary text-start"><i class="bi bi-book me-2"></i>Panduan Asesi</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
