@php
    $guestIdentity = app(\App\Modules\ApplicationSettings\Services\ApplicationSettingsService::class)->identity();
    $guestLogo = $guestIdentity['logo_url'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $guestIdentity['app_name'] }} - {{ $guestIdentity['app_footer_text'] }} {{ $guestIdentity['lsp_name'] }}.">
    <meta name="theme-color" content="#1d4ed8">
    <title>@yield('title', $guestIdentity['app_name'])</title>
    @if ($guestLogo)
        <link rel="icon" href="{{ $guestLogo }}">
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="sim-guest-body">
    <a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-light btn-sm" href="#main-content">Lewati ke konten utama</a>

    @yield('content')

    <footer class="border-top bg-white py-4 mt-auto">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-2">
                    @if ($guestLogo)
                        <img src="{{ $guestLogo }}" alt="Logo {{ $guestIdentity['lsp_name'] }}" style="height: 2.25rem; width: 2.25rem; object-fit: contain;">
                    @else
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary text-white" style="width: 2.25rem; height: 2.25rem;" aria-hidden="true">
                            <i class="bi bi-patch-check-fill"></i>
                        </span>
                    @endif
                    <div>
                        <div class="fw-semibold">{{ $guestIdentity['app_name'] }}</div>
                        <div class="small text-muted">{{ $guestIdentity['lsp_name'] }} &middot; {{ $guestIdentity['app_footer_text'] }}</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-3 small">
                    <a href="{{ route('dashboard') }}" class="link-secondary text-decoration-none">Dashboard</a>
                    <a href="{{ route('health') }}" class="link-secondary text-decoration-none" target="_blank" rel="noopener">Status Sistem</a>
                    <span class="text-muted">v{{ config('sim_serti.version') }}</span>
                </div>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
