@extends('layouts.public')

@section('title', 'Beranda')

@section('content')
    <section class="portal-hero py-5">
        <div class="container py-3">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        @if (! empty($identity['logo_url']))
                            <span class="d-inline-flex align-items-center justify-content-center bg-white rounded-4 shadow-sm p-2" style="width:4.5rem;height:4.5rem;">
                                <img src="{{ $identity['logo_url'] }}" alt="Logo {{ $identity['lsp_name'] ?? 'LSP' }}" style="max-width:100%;max-height:100%;object-fit:contain;">
                            </span>
                        @endif
                        <span class="badge rounded-pill bg-white bg-opacity-25 text-white">
                            <i class="bi bi-patch-check me-1"></i> Portal Informasi Publik LSP
                        </span>
                    </div>
                    <h1 class="display-6 fw-bold mb-3">Informasi Sertifikasi Kompetensi yang Transparan dan Terverifikasi</h1>
                    <p class="lead opacity-75 mb-4">
                        {{ $identity['lsp_name'] ?? 'LSP Komsindo' }} menyajikan informasi skema sertifikasi, jadwal uji kompetensi,
                        pelaksanaan asesmen, panduan asesi, serta verifikasi keabsahan sertifikat secara terbuka.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('public.schemes.index') }}" class="btn btn-light btn-lg">
                            <i class="bi bi-journal-check me-1"></i> Lihat Skema
                        </a>
                        <a href="{{ route('public.schedules.index') }}" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-calendar3 me-1"></i> Jadwal Uji
                        </a>
                        <a href="{{ route('public.certificates.index') }}" class="btn btn-outline-light btn-lg">
                            <i class="bi bi-shield-check me-1"></i> Cek Sertifikat
                        </a>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="portal-card p-4 text-body">
                        <div class="fw-semibold mb-3"><i class="bi bi-bar-chart-line me-1 text-primary"></i> Ringkasan Data Aktual</div>
                        <div class="row g-3 text-center">
                            <div class="col-4">
                                <div class="fs-3 fw-bold text-primary">{{ number_format($stats['active_schemes'] ?? 0, 0, ',', '.') }}</div>
                                <div class="small text-muted">Skema Aktif & Terpublikasi</div>
                            </div>
                            <div class="col-4">
                                <div class="fs-3 fw-bold text-primary">{{ number_format($stats['published_schedules'] ?? 0, 0, ',', '.') }}</div>
                                <div class="small text-muted">Jadwal Uji Mendatang</div>
                            </div>
                            <div class="col-4">
                                <div class="fs-3 fw-bold text-primary">{{ number_format($stats['ongoing_assessments'] ?? 0, 0, ',', '.') }}</div>
                                <div class="small text-muted">Asesmen Berlangsung</div>
                            </div>
                        </div>
                        <hr>
                        <div class="small text-muted">
                            <i class="bi bi-info-circle me-1"></i> Angka di atas dihitung langsung dari data internal aplikasi yang telah dipublikasikan.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($banners->isNotEmpty())
        <section class="py-4 bg-white border-bottom">
            <div class="container">
                <div id="portalBannerCarousel" class="carousel slide" data-bs-ride="carousel">
                    <div class="carousel-inner rounded-4 overflow-hidden">
                        @foreach ($banners as $banner)
                            <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                                <div class="p-4 p-lg-5" style="background: {{ $banner->background_color ?: 'linear-gradient(135deg,#1e3a8a,#2563eb)' }}; color:#fff;">
                                    <div class="row align-items-center g-3">
                                        <div class="col-lg-8">
                                            @if ($banner->image_path)
                                                <img src="{{ $banner->image_path }}" alt="{{ $banner->title }}" class="img-fluid rounded-3 mb-3" style="max-height:180px;object-fit:cover;">
                                            @endif
                                            <h2 class="h3 fw-bold mb-1">{{ $banner->title }}</h2>
                                            @if ($banner->subtitle)
                                                <div class="fw-semibold opacity-75 mb-2">{{ $banner->subtitle }}</div>
                                            @endif
                                            @if ($banner->description)
                                                <p class="mb-0 opacity-75">{{ $banner->description }}</p>
                                            @endif
                                        </div>
                                        <div class="col-lg-4 text-lg-end">
                                            @if ($banner->cta_label && $banner->cta_url)
                                                <a href="{{ $banner->cta_url }}" class="btn btn-light btn-lg">{{ $banner->cta_label }}</a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if ($banners->count() > 1)
                        <button class="carousel-control-prev" type="button" data-bs-target="#portalBannerCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Sebelumnya</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#portalBannerCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Berikutnya</span>
                        </button>
                    @endif
                </div>
            </div>
        </section>
    @endif

    <section class="py-5">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                <div>
                    <h2 class="h4 fw-bold mb-1">Skema Sertifikasi</h2>
                    <p class="text-muted small mb-0">Skema aktif, terpublikasi, dan masih berlaku.</p>
                </div>
                <a href="{{ route('public.schemes.index') }}" class="btn btn-sm btn-outline-primary">Semua Skema <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
            <div class="row g-3">
                @forelse ($featuredSchemes as $scheme)
                    <div class="col-md-6 col-lg-4">
                        <div class="portal-card h-100 p-4 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <span class="badge text-bg-light font-monospace">{{ $scheme->code }}</span>
                                <span class="badge text-bg-primary">{{ $scheme->competency_units_count ?? 0 }} Unit</span>
                            </div>
                            <h3 class="h6 fw-bold mb-2">
                                <a href="{{ route('public.schemes.show', $scheme->getKey()) }}" class="text-decoration-none text-body stretched-link">{{ $scheme->name }}</a>
                            </h3>
                            <p class="small text-muted flex-grow-1 mb-3">{{ \Illuminate\Support\Str::limit(strip_tags((string) $scheme->description), 120) ?: 'Informasi lengkap skema tersedia pada halaman detail.' }}</p>
                            <div class="small text-muted"><i class="bi bi-calendar-check me-1"></i> Berlaku s.d. {{ $scheme->effective_until?->format('d-m-Y') ?? 'tidak ditentukan' }}</div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="alert alert-light border mb-0">
                            <i class="bi bi-info-circle me-1"></i> Belum ada skema sertifikasi yang dipublikasikan ke portal publik.
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="py-5 bg-white border-top border-bottom">
        <div class="container">
            <div class="row g-5">
                <div class="col-lg-7">
                    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                        <div>
                            <h2 class="h4 fw-bold mb-1">Jadwal Uji Mendatang</h2>
                            <p class="text-muted small mb-0">Jadwal yang telah disetujui untuk tampil di portal publik.</p>
                        </div>
                        <a href="{{ route('public.schedules.index') }}" class="btn btn-sm btn-outline-primary">Kalender & Daftar <i class="bi bi-arrow-right ms-1"></i></a>
                    </div>
                    <div class="d-grid gap-2">
                        @forelse ($upcomingSchedules as $schedule)
                            <a href="{{ route('public.schedules.show', $schedule['id']) }}" class="portal-card p-3 text-decoration-none text-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="fw-semibold">{{ $schedule['scheme_name'] }}</div>
                                    @if (! empty($schedule['title']))
                                        <div class="small text-body">{{ $schedule['title'] }}</div>
                                    @endif
                                    <div class="small text-muted">
                                        <i class="bi bi-geo-alt me-1"></i>{{ $schedule['tuk_name'] ?? 'Lokasi belum ditentukan' }}
                                        @if ($schedule['tuk_city']) &middot; {{ $schedule['tuk_city'] }} @endif
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-semibold small"><i class="bi bi-calendar-event me-1"></i>{{ $schedule['assessment_date'] ? \Illuminate\Support\Carbon::parse($schedule['assessment_date'])->locale('id')->translatedFormat('d M Y') : '-' }}</div>
                                    <div class="small text-muted">{{ $schedule['start_time'] }} - {{ $schedule['end_time'] }}</div>
                                    <span class="badge text-bg-light mt-1">{{ $schedule['status'] }}</span>
                                </div>
                            </a>
                        @empty
                            <div class="alert alert-light border mb-0"><i class="bi bi-calendar-x me-1"></i> Belum ada jadwal uji mendatang yang dipublikasikan.</div>
                        @endforelse
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="d-flex justify-content-between align-items-end mb-3">
                        <div>
                            <h2 class="h4 fw-bold mb-1">Pengumuman</h2>
                            <p class="text-muted small mb-0">Informasi resmi terbaru dari LSP.</p>
                        </div>
                        <a href="{{ route('public.announcements.index') }}" class="btn btn-sm btn-outline-primary">Semua</a>
                    </div>
                    <div class="d-grid gap-2">
                        @forelse ($announcements as $announcement)
                            <a href="{{ route('public.announcements.show', $announcement->slug) }}" class="portal-card p-3 text-decoration-none text-body">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="fw-semibold">{{ $announcement->title }}</div>
                                    @if ($announcement->is_featured)
                                        <span class="badge text-bg-warning">Penting</span>
                                    @endif
                                </div>
                                <div class="small text-muted mt-1">{{ $announcement->published_at?->locale('id')->translatedFormat('d M Y') }}</div>
                                @if ($announcement->excerpt)
                                    <p class="small text-muted mb-0 mt-1">{{ \Illuminate\Support\Str::limit($announcement->excerpt, 110) }}</p>
                                @endif
                            </a>
                        @empty
                            <div class="alert alert-light border mb-0"><i class="bi bi-megaphone me-1"></i> Belum ada pengumuman terbaru.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
                <div>
                    <h2 class="h4 fw-bold mb-1">Panduan Asesi</h2>
                    <p class="text-muted small mb-0">Langkah-langkah penggunaan layanan sertifikasi sesuai fitur aplikasi.</p>
                </div>
                <a href="{{ route('public.guides.index') }}" class="btn btn-sm btn-outline-primary">Lihat Panduan <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
            <div class="row g-3">
                @forelse ($guides as $guide)
                    <div class="col-md-6 col-lg-3">
                        <div class="portal-card h-100 p-4">
                            <span class="badge text-bg-light mb-2">{{ $guide->category ?: 'Umum' }}</span>
                            <h3 class="h6 fw-bold">
                                <a href="{{ route('public.guides.show', $guide->slug) }}" class="text-decoration-none text-body stretched-link">{{ $guide->title }}</a>
                            </h3>
                            <p class="small text-muted mb-0">{{ \Illuminate\Support\Str::limit((string) $guide->summary, 100) }}</p>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="alert alert-light border mb-0"><i class="bi bi-book me-1"></i> Panduan asesi belum tersedia.</div>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section class="py-5 bg-white border-top">
        <div class="container">
            <div class="portal-card p-4 p-lg-5">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <h2 class="h4 fw-bold mb-2">Siap mendaftar sertifikasi kompetensi?</h2>
                        <p class="text-muted mb-0">
                            Buat akun Asesi terlebih dahulu, lengkapi profil, lalu pilih skema dan jadwal yang tersedia.
                            Tombol pendaftaran mengarah ke sistem registrasi resmi yang sama dengan Sprint 21A.
                        </p>
                    </div>
                    <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
                        @if (($settings['registration_enabled'] ?? true))
                            <a href="{{ route('register.asesi.form') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Daftar Akun Asesi</a>
                        @endif
                        <a href="{{ route('login') }}" class="btn btn-outline-primary"><i class="bi bi-box-arrow-in-right me-1"></i> Login</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
