@php
    $publicIdentity = $identity ?? app(\App\Modules\PublicPortal\Services\PublicPortalIdentityService::class)->identity();
    $publicAppName = $publicIdentity['app_name'] ?? 'SIM-SERTI KOMSINDO';
    $publicLspName = $publicIdentity['lsp_name'] ?? 'LSP Komsindo';
    $publicLogo = $publicIdentity['logo_url'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', $publicLspName.' - Portal Informasi Publik Sertifikasi Kompetensi')">
    <meta name="theme-color" content="#1d4ed8">
    <title>@yield('title', 'Beranda') &middot; {{ $publicAppName }}</title>
    @if ($publicLogo)
        <link rel="icon" href="{{ $publicLogo }}">
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
    <style>
        .portal-navbar { background: rgba(255,255,255,.97); border-bottom: 1px solid var(--sim-border); backdrop-filter: blur(8px); }
        .portal-brand-mark { display:inline-flex; align-items:center; justify-content:center; width:2.4rem; height:2.4rem; border-radius:.75rem; background: linear-gradient(135deg, #1d4ed8, #2563eb); color:#fff; }
        .portal-hero { background: radial-gradient(circle at 85% 10%, rgb(96 165 250 / 30%), transparent 32%), linear-gradient(140deg, #0f2a6b 0%, #1d4ed8 62%, #2563eb 100%); color:#fff; }
        .portal-card { border:1px solid var(--sim-border); border-radius:1rem; background:#fff; box-shadow:0 8px 24px rgb(15 23 42 / 5%); }
        .portal-stat { border:1px solid var(--sim-border); border-radius:1rem; background:#fff; padding:1.1rem 1.25rem; }
        .portal-footer { background:#0f172a; color:#cbd5e1; }
        .portal-footer a { color:#cbd5e1; text-decoration:none; }
        .portal-footer a:hover { color:#fff; }
        .portal-guide-content { line-height:1.8; }
        .portal-guide-content table { width:100%; border-collapse:collapse; margin-bottom:1rem; }
        .portal-guide-content th, .portal-guide-content td { border:1px solid var(--sim-border); padding:.5rem .65rem; }
        .portal-toc a { text-decoration:none; }
        .portal-toc a:hover { text-decoration:underline; }
        .portal-calendar-cell { min-height: 7.2rem; vertical-align: top; background:#fff; }
        .portal-calendar-cell.is-outside { background:#f8fafc; color:#94a3b8; }
        .portal-calendar-cell.is-today { box-shadow: inset 0 0 0 2px #2563eb; }
        .portal-calendar-event { display:block; font-size:.72rem; line-height:1.25; padding:.2rem .35rem; border-radius:.35rem; background:#e8f0ff; color:#1e3a8a; text-decoration:none; margin-bottom:.2rem; overflow:hidden; text-overflow:ellipsis; }
        .portal-calendar-event:hover { background:#dbeafe; color:#1e3a8a; }
        .portal-dropdown-menu { min-width: 15rem; }
        .portal-status-strip { border-left: 4px solid #2563eb; }
    </style>
</head>
<body class="d-flex flex-column min-vh-100 bg-light-subtle">
    <a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-light btn-sm" href="#main-content">Lewati ke konten utama</a>

    <nav class="navbar navbar-expand-lg portal-navbar sticky-top">
        <div class="container">
            <a href="{{ route('home') }}" class="navbar-brand d-flex align-items-center gap-2 text-decoration-none">
                @if ($publicLogo)
                    <img src="{{ $publicLogo }}" alt="Logo {{ $publicLspName }}" style="height:2.75rem;width:2.75rem;object-fit:contain;background:#fff;border-radius:.75rem;padding:.2rem;box-shadow:0 2px 8px rgb(15 23 42 / 12%);">
                @else
                    <span class="portal-brand-mark"><i class="bi bi-patch-check-fill fs-5"></i></span>
                @endif
                <span class="d-flex flex-column lh-1">
                    <span class="fw-bold text-body">{{ $publicAppName }}</span>
                    <span class="small text-muted">{{ $publicLspName }}</span>
                </span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#portalNavbar" aria-controls="portalNavbar" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="portalNavbar">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('home') ? 'active fw-semibold' : '' }}" href="{{ route('home') }}">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('public.profile') ? 'active fw-semibold' : '' }}" href="{{ route('public.profile') }}">Profil LSP</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('public.schemes.*') ? 'active fw-semibold' : '' }}" href="{{ route('public.schemes.index') }}">Skema Sertifikasi</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('public.schedules.*') ? 'active fw-semibold' : '' }}" href="{{ route('public.schedules.index') }}">Jadwal Uji</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('public.ongoing') ? 'active fw-semibold' : '' }}" href="{{ route('public.ongoing') }}">Uji Berlangsung</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('public.guides.*', 'public.announcements.*') ? 'active fw-semibold' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Informasi
                        </a>
                        <ul class="dropdown-menu portal-dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('public.guides.index') }}"><i class="bi bi-book me-2"></i>Panduan Asesi</a></li>
                            <li><a class="dropdown-item" href="{{ route('public.announcements.index') }}"><i class="bi bi-megaphone me-2"></i>Pengumuman</a></li>
                        </ul>
                    </li>
                </ul>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a href="{{ route('public.certificates.index') }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-shield-check me-1"></i> Cek Sertifikat
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-speedometer2 me-1"></i> Dashboard
                        </a>
                    @else
                        @if (app(\App\Modules\PublicPortal\Services\PublicPortalService::class)->registrationEnabled())
                            <a href="{{ route('register.asesi.form') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-person-plus me-1"></i> Daftar Asesi
                            </a>
                        @endif
                        <a href="{{ route('login') }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Login
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main id="main-content" class="flex-grow-1">
        @yield('content')
    </main>

    <footer class="portal-footer py-4 mt-auto">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        @if ($publicLogo)
                            <img src="{{ $publicLogo }}" alt="Logo {{ $publicLspName }}" style="height:2rem;width:2rem;object-fit:contain;background:#fff;border-radius:.5rem;padding:.15rem;">
                        @else
                            <span class="portal-brand-mark" style="width:2rem;height:2rem;"><i class="bi bi-patch-check-fill"></i></span>
                        @endif
                        <div>
                            <div class="fw-semibold text-white">{{ $publicAppName }}</div>
                            <div class="small">{{ $publicLspName }}</div>
                        </div>
                    </div>
                    <p class="small mb-0">{{ $publicIdentity['app_footer_text'] ?? 'Sistem Informasi Manajemen Sertifikasi Kompetensi' }}</p>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="fw-semibold text-white mb-2 small text-uppercase">Informasi</div>
                    <ul class="list-unstyled small d-grid gap-1 mb-0">
                        <li><a href="{{ route('public.profile') }}">Profil LSP</a></li>
                        <li><a href="{{ route('public.schemes.index') }}">Skema Sertifikasi</a></li>
                        <li><a href="{{ route('public.schedules.index') }}">Jadwal Uji Kompetensi</a></li>
                        <li><a href="{{ route('public.guides.index') }}">Panduan Asesi</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-4">
                    <div class="fw-semibold text-white mb-2 small text-uppercase">Kontak LSP</div>
                    <ul class="list-unstyled small d-grid gap-1 mb-0">
                        <li><i class="bi bi-geo-alt me-1"></i> {{ $publicIdentity['lsp_address'] ?? '-' }}</li>
                        <li><i class="bi bi-telephone me-1"></i> {{ $publicIdentity['lsp_contact'] ?? '-' }}</li>
                        @if (! empty($publicIdentity['lsp_email']))
                            <li><i class="bi bi-envelope me-1"></i> {{ $publicIdentity['lsp_email'] }}</li>
                        @endif
                        @if (! empty($publicIdentity['lsp_website']))
                            <li><i class="bi bi-globe me-1"></i> {{ $publicIdentity['lsp_website'] }}</li>
                        @endif
                    </ul>
                </div>
            </div>
            <hr class="border-secondary my-3">
            <div class="d-flex flex-column flex-md-row justify-content-between gap-2 small">
                <span>&copy; {{ date('Y') }} {{ $publicLspName }}. Seluruh hak cipta dilindungi.</span>
                <span class="d-flex gap-3">
                    <a href="{{ route('public.certificates.index') }}">Cek Sertifikat</a>
                    <a href="{{ route('public.announcements.index') }}">Pengumuman</a>
                    <a href="{{ route('login') }}">Login</a>
                </span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
