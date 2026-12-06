<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="SIM-SERTI KOMSINDO - Sistem Informasi Manajemen Sertifikasi Kompetensi LSP Komsindo.">
    <meta name="theme-color" content="#1d4ed8">
    <title>@yield('title', config('app.name'))</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="sim-guest-body">
    <a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-light btn-sm" href="#main-content">Lewati ke konten utama</a>

    @yield('content')

    <footer class="border-top bg-white py-4 mt-auto">
        <div class="container">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <div class="fw-semibold">{{ config('app.name') }}</div>
                    <div class="small text-muted">{{ config('sim_serti.organization') }} &middot; Sistem Informasi Manajemen Sertifikasi Kompetensi</div>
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
